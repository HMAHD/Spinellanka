<?php

use App\Domain\Catalog\Services\DriverAssignmentService;
use App\Domain\Catalog\Services\DriverService;
use App\Domain\Catalog\Services\ExtraService;
use App\Domain\Catalog\Services\VehicleService;
use App\Domain\Identity\Permission;
use App\Domain\Identity\Role;
use App\Domain\Identity\Services\MfaPolicyService;
use App\Domain\Identity\Services\SessionRevocationService;
use App\Domain\Pricing\Services\ExchangeRateService;
use App\Domain\Pricing\Services\PricingRuleService;
use App\Domain\Pricing\Services\RentPolicyService;
use App\Models\AuditEvent;
use App\Models\User;
use Database\Seeders\StagingSyntheticFixturesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
    config(['session.driver' => 'database']);
});

test('staff shell end-to-end journey: login, mfa, denied access, logout, and revocation', function (): void {
    // 1. First-Owner Provisioning via CLI
    $this->artisan('staff:create-owner', [
        '--name' => 'Lead Owner',
        '--email' => 'lead@spinellanka.test',
        '--generate-password' => true,
        '--force' => true,
    ])->assertSuccessful();

    $owner = User::where('email', 'lead@spinellanka.test')->firstOrFail();
    expect($owner->hasRole(Role::OwnerAdmin->value))->toBeTrue();

    // 2. Unenrolled owner accesses /admin directly under the default optional MFA policy
    expect(app(MfaPolicyService::class)->isMfaRequired())->toBeFalse();
    $this->actingAs($owner)->get('/admin')->assertOk();

    // 3. Complete MFA enrollment
    $owner->app_authentication_secret = 'mock_totp_secret_for_lead';
    $owner->save();

    // 4. Enrolled owner visits /admin and /admin/users successfully
    $this->actingAs($owner)->get('/admin')->assertOk();
    $this->actingAs($owner)->get('/admin/users')->assertOk();
    $this->actingAs($owner)->get('/admin/audit-events')->assertOk();

    // 5. Create a Staff user (operational role only)
    $staff = User::create([
        'name' => 'Operational Staff',
        'email' => 'operations@spinellanka.test',
        'password' => Hash::make('StaffPassword123!'),
        'is_active' => true,
        'token_version' => 1,
    ]);
    $staff->app_authentication_secret = 'mock_totp_secret_staff';
    $staff->save();
    $staff->assignRole(Role::Staff->value);

    // 6. Staff can access panel dashboard, but is DENIED access to staff management (/admin/users)
    $this->flushSession();
    $resp = $this->actingAs($staff)->get('/admin');
    $resp->assertOk();
    $this->actingAs($staff)->get('/admin/users')->assertStatus(403);

    // 7. Session revocation for staff user
    $revocationService = app(SessionRevocationService::class);
    $revocationService->revokeUserSessions($staff);
    expect($staff->fresh()->token_version)->toBe(2);

    // 8. Staff attempting to use old session (token_version = 1) is blocked
    $this->actingAs($staff)
        ->withSession(['token_version' => 1])
        ->get('/admin')
        ->assertStatus(403);

    // 9. Logout terminates session and is audited
    $this->actingAs($owner)->post('/admin/logout');
    expect(Auth::check())->toBeFalse();

    $logoutAudit = AuditEvent::where('action', 'auth.logout')
        ->where('actor_email', 'lead@spinellanka.test')
        ->first();
    expect($logoutAudit)->not->toBeNull();
});

test('owner shell renders LankaRide brand and ordered navigation', function (): void {
    $owner = User::factory()->create([
        'is_active' => true,
        'app_authentication_secret' => 'mock_totp_owner',
    ]);
    $owner->assignRole(Role::OwnerAdmin->value);

    $this->actingAs($owner)
        ->get('/admin')
        ->assertOk()
        ->assertSee('LankaRide Operations')
        ->assertSee('images/brand/lankaride-light.svg', false)
        ->assertSee('images/brand/lankaride-dark.svg', false)
        ->assertSeeInOrder([
            'Overview',
            'Operations',
            'Catalog &amp; Fleet',
            'Offers &amp; Promotions',
            'Pricing &amp; Policies',
            'Privacy &amp; Compliance',
            'Audit &amp; Security',
            'Staff Administration',
            'System',
        ], false);
});

test('least privilege shell omits unauthorized groups', function (): void {
    $standardStaff = User::factory()->create([
        'is_active' => true,
        'app_authentication_secret' => 'mock_totp_standard_staff',
    ]);
    $standardStaff->assignRole(Role::Staff->value);

    $this->actingAs($standardStaff)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Operations')
        ->assertSee('Catalog &amp; Fleet', false)
        ->assertSee('Privacy &amp; Compliance', false)
        ->assertSee('Audit &amp; Security', false)
        ->assertDontSee('Data Exports')
        ->assertDontSee('Staff Administration')
        ->assertDontSee('Offers &amp; Promotions', false)
        ->assertDontSee('Pricing &amp; Policies', false)
        ->assertDontSee('System');
});

test('booking-only least privilege shell omits all non-operations groups', function (): void {
    Spatie\Permission\Models\Role::findByName(Role::Staff->value, 'web')->syncPermissions([]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $bookingOnly = User::factory()->create([
        'is_active' => true,
        'app_authentication_secret' => 'mock_totp_booking_only',
    ]);
    $bookingOnly->assignRole(Role::Staff->value);
    $bookingOnly->givePermissionTo(Permission::BookingView->value);

    $this->actingAs($bookingOnly)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Operations')
        ->assertDontSee('Staff Administration')
        ->assertDontSee('Audit &amp; Security', false)
        ->assertDontSee('Privacy &amp; Compliance', false)
        ->assertDontSee('Offers &amp; Promotions', false)
        ->assertDontSee('Pricing &amp; Policies', false)
        ->assertDontSee('Catalog &amp; Fleet', false)
        ->assertDontSee('System');
});

test('synthetic staging shell renders a visible warning', function (): void {
    $owner = User::factory()->create([
        'is_active' => true,
        'app_authentication_secret' => 'mock_totp_synth',
    ]);
    $owner->assignRole(Role::OwnerAdmin->value);

    app(StagingSyntheticFixturesSeeder::class)->run(
        app(VehicleService::class),
        app(DriverService::class),
        app(DriverAssignmentService::class),
        app(ExtraService::class),
        app(PricingRuleService::class),
        app(ExchangeRateService::class),
        app(RentPolicyService::class),
    );

    $this->actingAs($owner)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Staging synthetic fixtures active');
});
