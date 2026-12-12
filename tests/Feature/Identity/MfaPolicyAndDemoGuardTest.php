<?php

declare(strict_types=1);

use App\Domain\Identity\Permission;
use App\Domain\Identity\Role;
use App\Domain\Identity\Services\MfaPolicyService;
use App\Filament\Pages\Auth\ForcePasswordChange;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ProviderSettings;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\AuditEvent;
use App\Models\User;
use Database\Seeders\DemoAdminSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
});

test('mfa policy defaults to optional in every environment, while persisting owner-only audited overrides', function (): void {
    $originalEnvironment = app()->environment();
    $policyService = app(MfaPolicyService::class);
    $panel = Filament::getPanel('admin');

    try {
        foreach (['local', 'staging', 'production'] as $env) {
            app()->detectEnvironment(fn (): string => $env);
            expect($policyService->isMfaRequired())->toBeFalse()
                ->and($panel->isMultiFactorAuthenticationRequired())->toBeFalse();
        }
    } finally {
        app()->detectEnvironment(fn (): string => $originalEnvironment);
    }

    $staff = User::factory()->create(['password' => Hash::make('StaffStrongPass!2026')]);
    $staff->assignRole(Role::Staff->value);
    $staff->givePermissionTo(Permission::ConfigManage->value);

    expect(fn () => $policyService->updatePolicy('required', $staff, 'Non-owner attempt'))
        ->toThrow(AuthorizationException::class);

    $owner = User::factory()->create([
        'password' => Hash::make('OwnerStrongPass!2026'),
        'app_authentication_secret' => 'EXISTING_OWNER_TOTP_SECRET',
        'app_authentication_recovery_codes' => ['REC-001', 'REC-002'],
    ]);
    $owner->assignRole(Role::OwnerAdmin->value);

    Livewire::actingAs($owner)
        ->test(ProviderSettings::class)
        ->callAction('configure_mfa_policy', data: [
            'policy' => 'required',
            'reason' => 'Requiring authenticator apps for all active staff accounts.',
            'reauth_password' => 'WrongPassword!',
        ])
        ->assertHasActionErrors(['reauth_password']);

    expect($policyService->isMfaRequired())->toBeFalse();

    Livewire::actingAs($owner)
        ->test(ProviderSettings::class)
        ->callAction('configure_mfa_policy', data: [
            'policy' => 'required',
            'reason' => 'Requiring authenticator apps for all active staff accounts.',
            'reauth_password' => 'OwnerStrongPass!2026',
        ])
        ->assertHasNoActionErrors();

    expect($policyService->isMfaRequired())->toBeTrue()
        ->and($panel->isMultiFactorAuthenticationRequired())->toBeTrue();

    // Changing global policy never removes an enrolled user's TOTP secret or recovery codes
    $owner->refresh();
    expect($owner->app_authentication_secret)->toBe('EXISTING_OWNER_TOTP_SECRET')
        ->and($owner->app_authentication_recovery_codes)->toBe(['REC-001', 'REC-002']);

    $audit = AuditEvent::where('action', 'security.mfa_policy.updated')->latest('id')->first();
    expect($audit)->not->toBeNull()
        ->and($audit?->metadata['to'] ?? null)->toBe('required');

    Livewire::actingAs($owner)
        ->test(ProviderSettings::class)
        ->callAction('configure_mfa_policy', data: [
            'policy' => 'optional',
            'reason' => 'Temporarily onboarding second owner during initial hardware setup.',
            'reauth_password' => 'OwnerStrongPass!2026',
        ])
        ->assertHasNoActionErrors();

    $owner->refresh();
    expect($policyService->isMfaRequired())->toBeFalse()
        ->and($panel->isMultiFactorAuthenticationRequired())->toBeFalse()
        ->and($owner->app_authentication_secret)->toBe('EXISTING_OWNER_TOTP_SECRET')
        ->and($owner->app_authentication_recovery_codes)->toBe(['REC-001', 'REC-002']);
});

test('disabling user mfa requires owner confirmation and reauth, wipes secret and recovery codes, revokes sessions, and audits', function (): void {
    $owner = User::factory()->create([
        'password' => Hash::make('OwnerStrongPass!2026'),
        'app_authentication_secret' => 'OWNER_TOTP',
    ]);
    $owner->assignRole(Role::OwnerAdmin->value);

    $target = User::factory()->create([
        'name' => 'Lost Device Staff',
        'email' => 'lost-device@spinellanka.test',
        'app_authentication_secret' => 'STAFF_SECRET_TO_CLEAR',
        'app_authentication_recovery_codes' => ['CODE-111', 'CODE-222'],
        'token_version' => 1,
    ]);
    $target->assignRole(Role::Staff->value);

    DB::table('sessions')->insert([
        'id' => 'staff-old-session-id',
        'user_id' => $target->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'TestBrowser',
        'payload' => base64_encode('test'),
        'last_activity' => now()->unix(),
    ]);

    Livewire::actingAs($owner)
        ->test(ManageUsers::class)
        ->callTableAction('disable_mfa', $target, data: [
            'reason' => 'Lost hardware authenticator verified by phone.',
            'reauth_password' => 'WrongPassword!',
        ])
        ->assertHasTableActionErrors(['reauth_password']);

    $target->refresh();
    expect($target->app_authentication_secret)->toBe('STAFF_SECRET_TO_CLEAR');

    Livewire::actingAs($owner)
        ->test(ManageUsers::class)
        ->callTableAction('disable_mfa', $target, data: [
            'reason' => 'Lost hardware authenticator verified by phone.',
            'reauth_password' => 'OwnerStrongPass!2026',
        ])
        ->assertHasNoTableActionErrors();

    $target->refresh();
    expect($target->app_authentication_secret)->toBeNull()
        ->and($target->app_authentication_recovery_codes)->toBeNull()
        ->and($target->token_version)->toBe(2)
        ->and(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0);

    $audit = AuditEvent::where('action', 'security.mfa.disabled')->latest('id')->first();
    expect($audit)->not->toBeNull()
        ->and($audit?->auditable_id)->toBe($target->id);
});

test('demo admin@gmail.com account is blocked in production and enforces visible labeling plus forced password replacement locally', function (): void {
    $originalEnvironment = app()->environment();

    try {
        app()->detectEnvironment(fn (): string => 'production');
        Config::set('installer.demo_mode', true);

        expect(fn () => app(DemoAdminSeeder::class)->run())
            ->toThrow(RuntimeException::class);

        app()->detectEnvironment(fn (): string => 'local');
        Config::set('installer.demo_mode', false);
        expect(fn () => app(DemoAdminSeeder::class)->run())
            ->toThrow(RuntimeException::class);

        Config::set('installer.demo_mode', true);
        app(DemoAdminSeeder::class)->run();

        $demo = User::where('email', 'admin@gmail.com')->firstOrFail();
        expect($demo->is_demo_account)->toBeTrue()
            ->and($demo->must_change_password)->toBeTrue()
            ->and(Hash::check('admin', $demo->password))->toBeTrue();

        // Accessing admin dashboard while must_change_password = true redirects to forced replacement
        $this->actingAs($demo)
            ->get(Dashboard::getUrl())
            ->assertRedirect(ForcePasswordChange::getUrl());

        // Forced replacement page displays Demo notice and updates password securely
        $r178 = $this->actingAs($demo)->get(ForcePasswordChange::getUrl());
        expect($r178->status())->toBe(200, 'ForcePasswordChange redirected to: '.(string) $r178->headers->get('location'));
        $r178->assertSee('Demo');
    } finally {
        app()->detectEnvironment(fn (): string => $originalEnvironment);
    }

    Livewire::actingAs($demo)
        ->test(ForcePasswordChange::class)
        ->fillForm([
            'current_password' => 'admin',
            'password' => 'ReplacedStrong!2026',
            'password_confirmation' => 'ReplacedStrong!2026',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $demo->refresh();
    $demo->app_authentication_secret = 'LOCAL_DEMO_TOTP';
    $demo->save();

    $this->flushSession();

    expect($demo->must_change_password)->toBeFalse()
        ->and(Hash::check('ReplacedStrong!2026', $demo->password))->toBeTrue();

    $response = $this->actingAs($demo)->get(Dashboard::getUrl());
    expect($response->status())->toBe(200, 'Redirected to: '.(string) $response->headers->get('location'));
    $response->assertSee('Demo Account');
});
