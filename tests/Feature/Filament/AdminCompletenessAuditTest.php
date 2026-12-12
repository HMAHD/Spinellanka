<?php

declare(strict_types=1);

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Identity\Permission;
use App\Domain\Identity\Role;
use App\Domain\Payment\Enums\FinancialDocumentType;
use App\Filament\Pages\BrandMediaSettings;
use App\Filament\Pages\ConfigurationManagement;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\OperationsCalendar;
use App\Filament\Pages\ProviderSettings;
use App\Filament\Resources\AuditEvents\AuditEventResource;
use App\Filament\Resources\Catalog\Drivers\DriverResource;
use App\Filament\Resources\Catalog\Extras\ExtraResource;
use App\Filament\Resources\Catalog\Vehicles\VehicleResource;
use App\Filament\Resources\Offers\Deals\DealResource;
use App\Filament\Resources\Offers\Promotions\PromotionResource;
use App\Filament\Resources\Offers\Reviews\ReviewResource;
use App\Filament\Resources\Operations\Bookings\BookingResource;
use App\Filament\Resources\Operations\Bookings\Pages\ViewBooking;
use App\Filament\Resources\Operations\Bookings\RelationManagers\FinancialDocumentsRelationManager;
use App\Filament\Resources\Operations\Bookings\RelationManagers\MessageDeliveriesRelationManager;
use App\Filament\Resources\Operations\Bookings\RelationManagers\PaymentTransactionsRelationManager;
use App\Filament\Resources\Operations\Bookings\RelationManagers\ProposalsRelationManager;
use App\Filament\Resources\Operations\ExchangeRateBases\ExchangeRateBasisResource;
use App\Filament\Resources\Operations\Handovers\HandoverResource;
use App\Filament\Resources\Operations\Incidents\IncidentResource;
use App\Filament\Resources\Operations\MessageDeliveries\MessageDeliveryResource;
use App\Filament\Resources\Operations\Payments\PaymentTransactionResource;
use App\Filament\Resources\Operations\PricingRules\PricingRuleResource;
use App\Filament\Resources\Operations\Privacy\DataExportResource;
use App\Filament\Resources\Operations\Privacy\DataRequestResource;
use App\Filament\Resources\Operations\Privacy\LegalHoldResource;
use App\Filament\Resources\Operations\Privacy\Pages\ManageLegalHolds;
use App\Filament\Resources\Operations\RentPolicies\RentPolicyResource;
use App\Filament\Resources\Operations\ScheduleBlocks\ScheduleBlockResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Booking;
use App\Models\FinancialDocument;
use App\Models\LegalHold;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
});

test('all filament resources, pages, relation managers, and staff financial documents enforce strict permission boundaries', function (): void {
    Storage::fake('local');

    $booking = Booking::factory()->create(['status' => BookingStatus::Confirmed]);
    $filePath = "documents/{$booking->id}/REC-AUDIT-01.html";
    Storage::disk('local')->put('private/'.$filePath, '<html><body>Receipt</body></html>');
    FinancialDocument::create([
        'booking_id' => $booking->id,
        'document_type' => FinancialDocumentType::Receipt,
        'document_number' => 'REC-AUDIT-01',
        'version' => 1,
        'amount_minor_units' => 10000,
        'currency' => 'USD',
        'file_path' => $filePath,
        'checksum' => 'auditchecksum',
        'issued_at' => now(),
    ]);

    // 1. Booking-Only staff (narrow Staff role with only BookingView)
    $staffRole = SpatieRole::where('name', Role::Staff->value)->firstOrFail();
    $staffRole->syncPermissions([Permission::BookingView->value]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $bookingOnly = User::factory()->create(['app_authentication_secret' => 'TOTP_BKG_ONLY']);
    $bookingOnly->assignRole(Role::Staff->value);

    // Booking-only user cannot view payment/financial documents or non-booking resources
    $this->actingAs($bookingOnly)
        ->get(route('staff.documents.view', ['booking' => $booking->id, 'documentNumber' => 'REC-AUDIT-01']))
        ->assertForbidden();

    expect(FinancialDocumentsRelationManager::canViewForRecord($booking, ViewBooking::class))->toBeFalse()
        ->and(PaymentTransactionsRelationManager::canViewForRecord($booking, ViewBooking::class))->toBeFalse()
        ->and(ProposalsRelationManager::canViewForRecord($booking, ViewBooking::class))->toBeTrue()
        ->and(MessageDeliveriesRelationManager::canViewForRecord($booking, ViewBooking::class))->toBeTrue()
        ->and(BookingResource::canViewAny())->toBeTrue()
        ->and(PaymentTransactionResource::canViewAny())->toBeFalse()
        ->and(DealResource::canViewAny())->toBeFalse()
        ->and(PromotionResource::canViewAny())->toBeFalse()
        ->and(ReviewResource::canViewAny())->toBeFalse()
        ->and(PricingRuleResource::canViewAny())->toBeFalse()
        ->and(ExchangeRateBasisResource::canViewAny())->toBeFalse()
        ->and(RentPolicyResource::canViewAny())->toBeFalse()
        ->and(LegalHoldResource::canViewAny())->toBeFalse()
        ->and(DataRequestResource::canViewAny())->toBeFalse()
        ->and(DataExportResource::canViewAny())->toBeFalse()
        ->and(AuditEventResource::canViewAny())->toBeFalse()
        ->and(UserResource::canViewAny())->toBeFalse()
        ->and(ProviderSettings::canAccess())->toBeFalse()
        ->and(BrandMediaSettings::canAccess())->toBeFalse()
        ->and(ConfigurationManagement::canAccess())->toBeFalse();

    $this->flushSession();

    // 2. Owner/Admin can access every wired operational surface cleanly (200 OK)
    $owner = User::factory()->create([
        'password' => Hash::make('OwnerStrongPass!2026'),
        'app_authentication_secret' => 'TOTP_OWNER_FULL',
    ]);
    $owner->assignRole(Role::OwnerAdmin->value);

    $ownerUrls = [
        Dashboard::getUrl(),
        OperationsCalendar::getUrl(),
        ConfigurationManagement::getUrl(),
        ProviderSettings::getUrl(),
        BrandMediaSettings::getUrl(),
        BookingResource::getUrl('index'),
        BookingResource::getUrl('view', ['record' => $booking]),
        VehicleResource::getUrl('index'),
        DriverResource::getUrl('index'),
        ExtraResource::getUrl('index'),
        ScheduleBlockResource::getUrl('index'),
        HandoverResource::getUrl('index'),
        IncidentResource::getUrl('index'),
        MessageDeliveryResource::getUrl('index'),
        PaymentTransactionResource::getUrl('index'),
        DealResource::getUrl('index'),
        PromotionResource::getUrl('index'),
        ReviewResource::getUrl('index'),
        PricingRuleResource::getUrl('index'),
        ExchangeRateBasisResource::getUrl('index'),
        RentPolicyResource::getUrl('index'),
        LegalHoldResource::getUrl('index'),
        DataRequestResource::getUrl('index'),
        DataExportResource::getUrl('index'),
        AuditEventResource::getUrl('index'),
        UserResource::getUrl('index'),
    ];

    foreach ($ownerUrls as $url) {
        $this->actingAs($owner)->get($url)->assertOk();
    }

    // 3. LegalHold view form schema & releaseHold reauthentication both work safely
    $hold = LegalHold::create([
        'booking_id' => $booking->id,
        'reason' => 'Dispute preservation',
        'is_active' => true,
        'applied_by_user_id' => $owner->id,
        'applied_at' => now(),
    ]);

    Livewire::actingAs($owner)
        ->test(ManageLegalHolds::class)
        ->callTableAction('releaseHold', $hold, data: [
            'release_reason' => 'Closed dispute',
            'reauth_password' => 'WrongPassword!',
        ])
        ->assertHasTableActionErrors(['reauth_password']);

    expect($hold->fresh()?->is_active)->toBeTrue();

    Livewire::actingAs($owner)
        ->test(ManageLegalHolds::class)
        ->callTableAction('releaseHold', $hold, data: [
            'release_reason' => 'Closed dispute',
            'reauth_password' => 'OwnerStrongPass!2026',
        ])
        ->assertHasNoTableActionErrors();

    expect($hold->fresh()?->is_active)->toBeFalse();
});
