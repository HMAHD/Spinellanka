<?php

declare(strict_types=1);

use App\Domain\Availability\Enums\ScheduleBlockKind;
use App\Domain\Availability\Enums\ScheduleBlockStatus;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Identity\Permission;
use App\Domain\Identity\Role;
use App\Domain\Messaging\Enums\MessageChannel;
use App\Domain\Messaging\Enums\MessageDeliveryStatus;
use App\Domain\Operations\Enums\IncidentSeverity;
use App\Domain\Operations\Enums\IncidentStatus;
use App\Domain\Operations\Enums\IncidentType;
use App\Domain\Operations\Services\DashboardAnalyticsService;
use App\Domain\Payment\Enums\PaymentMethod;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Enums\PaymentType;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Catalog\Vehicles\VehicleResource;
use App\Filament\Resources\Operations\Bookings\BookingResource;
use App\Filament\Resources\Operations\Incidents\IncidentResource;
use App\Filament\Resources\Operations\MessageDeliveries\MessageDeliveryResource;
use App\Filament\Resources\Operations\Payments\PaymentTransactionResource;
use App\Filament\Widgets\BookingPipelineChartWidget;
use App\Filament\Widgets\FleetWorkloadChartWidget;
use App\Filament\Widgets\ProviderReadinessWidget;
use App\Filament\Widgets\ServiceDemandChartWidget;
use App\Filament\Widgets\SettledPaymentTrendChartWidget;
use App\Models\AirportPickupDetail;
use App\Models\Booking;
use App\Models\Incident;
use App\Models\MessageDelivery;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleScheduleBlock;
use Carbon\Carbon;
use Filament\Widgets\AccountWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
});

test('owner dashboard renders operational stats and analytics charts without standalone sign out or provider readiness widgets', function (): void {
    config([
        'services.google_maps.api_key' => 'SECRET_GMAPS_KEY_XYZ',
        'services.stripe.secret' => 'sk_live_SECRET_STRIPE_999',
    ]);

    $owner = User::factory()->create([
        'is_active' => true,
        'app_authentication_secret' => 'mock_totp_owner_dash',
    ]);
    $owner->assignRole(Role::OwnerAdmin->value);

    $vehicle = Vehicle::factory()->create(['public_name' => 'Executive Prado', 'license_plate' => 'WP-OWN-01']);

    $submitted = Booking::factory()->create([
        'reference' => 'BKG-SUB-DASH1',
        'vehicle_id' => $vehicle->id,
        'status' => BookingStatus::Submitted,
    ]);

    $pickupTime = Carbon::now('Asia/Colombo')->addHours(4);
    $confirmed = Booking::factory()->create([
        'reference' => 'BKG-CONF-DASH1',
        'vehicle_id' => $vehicle->id,
        'service_type' => ServiceType::AirportPickup->value,
        'status' => BookingStatus::Confirmed,
        'assigned_driver_id' => null,
    ]);
    AirportPickupDetail::create([
        'booking_id' => $confirmed->id,
        'airport' => 'CMB',
        'flight_number' => 'UL225',
        'arrival_time' => $pickupTime,
        'passenger_count' => 2,
        'luggage_count' => 2,
        'destination_text' => 'Colombo 07',
    ]);

    VehicleScheduleBlock::factory()->create([
        'vehicle_id' => $vehicle->id,
        'source_type' => Booking::class,
        'source_id' => $confirmed->id,
        'kind' => ScheduleBlockKind::ConfirmedBooking,
        'status' => ScheduleBlockStatus::Active,
        'starts_at' => $pickupTime,
        'ends_at' => $pickupTime->copy()->addHours(2),
        'effective_start' => $pickupTime,
        'effective_end' => $pickupTime->copy()->addHours(2),
        'blocks_availability' => true,
    ]);

    PaymentTransaction::create([
        'booking_id' => $confirmed->id,
        'payment_method' => PaymentMethod::OnlineCard,
        'payment_type' => PaymentType::Full,
        'amount_minor_units' => 12000,
        'currency' => 'USD',
        'status' => PaymentStatus::Failed,
        'gateway_transaction_id' => 'GW-DASH-FAIL',
        'idempotency_key' => 'idemp-dash-fail-1',
    ]);

    MessageDelivery::factory()->create([
        'booking_id' => $confirmed->id,
        'channel' => MessageChannel::Email,
        'status' => MessageDeliveryStatus::Failed,
        'recipient_identifier' => 'traveler.private@example.com',
        'last_error_message' => 'RAW_PROVIDER_STACK_SECRET',
    ]);

    Incident::create([
        'incident_number' => 'INC-DASH-01',
        'booking_id' => $confirmed->id,
        'vehicle_id' => $vehicle->id,
        'type' => IncidentType::Breakdown,
        'severity' => IncidentSeverity::Critical,
        'status' => IncidentStatus::Reported,
        'description' => 'Brake warning light during test inspection.',
        'occurred_at' => Carbon::now('Asia/Colombo')->subHour(),
        'reported_at' => Carbon::now('Asia/Colombo')->subMinutes(30),
    ]);

    $response = $this->actingAs($owner)->get(Dashboard::getUrl());

    $response->assertOk()
        ->assertSee('Submitted Requests')
        ->assertSee('Payment Attention')
        ->assertSee('Active Critical Incidents')
        ->assertSee('Operational Alerts')
        ->assertSee('Upcoming Operations (Next 24h)')
        ->assertSee('Fleet Readiness')
        ->assertSee('Booking Pipeline (Last 30 Days)')
        ->assertSee('Fleet Workload (Next 7 Days)')
        ->assertSee('Settled Payments (Last 30 Days)')
        ->assertSee(route('filament.admin.auth.logout'), false)
        ->assertDontSee('Provider Readiness')
        ->assertSee(BookingResource::getUrl('view', ['record' => $confirmed]), false)
        ->assertSee(IncidentResource::getUrl('index'), false)
        ->assertSee(PaymentTransactionResource::getUrl('index'), false)
        ->assertSee(MessageDeliveryResource::getUrl('index'), false)
        ->assertDontSee('SECRET_GMAPS_KEY_XYZ')
        ->assertDontSee('sk_live_SECRET_STRIPE_999')
        ->assertDontSee('traveler.private@example.com')
        ->assertDontSee('RAW_PROVIDER_STACK_SECRET');

    expect(BookingPipelineChartWidget::canView())->toBeTrue()
        ->and(FleetWorkloadChartWidget::canView())->toBeTrue()
        ->and(SettledPaymentTrendChartWidget::canView())->toBeTrue()
        ->and((new Dashboard)->getWidgets())->not->toContain(ProviderReadinessWidget::class)
        ->and((new Dashboard)->getWidgets())->not->toContain(AccountWidget::class);
});

test('booking-only staff dashboard hides payment, incident, fleet, and provider widgets and data', function (): void {
    Spatie\Permission\Models\Role::findByName(Role::Staff->value, 'web')->syncPermissions([]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $bookingOnly = User::factory()->create([
        'is_active' => true,
        'app_authentication_secret' => 'mock_totp_booking_dash',
    ]);
    $bookingOnly->assignRole(Role::Staff->value);
    $bookingOnly->givePermissionTo(Permission::BookingView->value);

    $this->actingAs($bookingOnly)
        ->get(Dashboard::getUrl())
        ->assertOk()
        ->assertSee('Submitted Requests')
        ->assertSee('Unassigned Trips (48h)')
        ->assertSee('Failed Message Deliveries')
        ->assertSee('Booking Pipeline (Last 30 Days)')
        ->assertSee('Service Demand (Last 30 Days)')
        ->assertDontSee('Fleet Workload (Next 7 Days)')
        ->assertDontSee('Settled Payments (Last 30 Days)')
        ->assertDontSee('Payment Attention')
        ->assertDontSee('Active Critical Incidents')
        ->assertDontSee('Fleet Readiness')
        ->assertDontSee('Provider Readiness');

    expect(BookingPipelineChartWidget::canView())->toBeTrue()
        ->and(ServiceDemandChartWidget::canView())->toBeTrue()
        ->and(FleetWorkloadChartWidget::canView())->toBeFalse()
        ->and(SettledPaymentTrendChartWidget::canView())->toBeFalse();
});

test('fleet-only staff dashboard shows fleet readiness and conflict alerts only without booking, payment, incident, or provider details', function (): void {
    Spatie\Permission\Models\Role::findByName(Role::Staff->value, 'web')->syncPermissions([]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $fleetOnly = User::factory()->create([
        'is_active' => true,
        'app_authentication_secret' => 'mock_totp_fleet_dash',
    ]);
    $fleetOnly->assignRole(Role::Staff->value);
    $fleetOnly->givePermissionTo(Permission::FleetView->value);

    $vehicle = Vehicle::factory()->create(['public_name' => 'Fleet Camry', 'license_plate' => 'WP-FLT-88']);
    $pickupTime = Carbon::now('Asia/Colombo')->addHours(4);
    $booking = Booking::factory()->create([
        'reference' => 'BKG-SECRET-FLT',
        'vehicle_id' => $vehicle->id,
        'service_type' => ServiceType::AirportPickup->value,
        'status' => BookingStatus::Confirmed,
        'assigned_driver_id' => null,
    ]);
    AirportPickupDetail::create([
        'booking_id' => $booking->id,
        'airport' => 'CMB',
        'flight_number' => 'UL777',
        'arrival_time' => $pickupTime,
        'passenger_count' => 2,
        'luggage_count' => 2,
        'destination_text' => 'Secret Guest Residence',
    ]);

    $this->actingAs($fleetOnly)
        ->get(Dashboard::getUrl())
        ->assertOk()
        ->assertSee('Fleet Readiness')
        ->assertSee('Fleet Workload (Next 7 Days)')
        ->assertSee(VehicleResource::getUrl('index'), false)
        ->assertDontSee('Booking Pipeline (Last 30 Days)')
        ->assertDontSee('Settled Payments (Last 30 Days)')
        ->assertDontSee('Submitted Requests')
        ->assertDontSee('Payment Attention')
        ->assertDontSee('Active Critical Incidents')
        ->assertDontSee('Provider Readiness')
        ->assertDontSee('BKG-SECRET-FLT')
        ->assertDontSee('Secret Guest Residence');
});

test('payment-only staff dashboard sees settled payment chart while enforcing empty state and strict currency separation', function (): void {
    Spatie\Permission\Models\Role::findByName(Role::Staff->value, 'web')->syncPermissions([]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $paymentStaff = User::factory()->create([
        'is_active' => true,
        'app_authentication_secret' => 'mock_totp_pay_dash',
    ]);
    $paymentStaff->assignRole(Role::Staff->value);
    $paymentStaff->givePermissionTo(Permission::PaymentView->value);

    // Empty database: chart returns cleanly with zero transactions and null active currency
    $analytics = app(DashboardAnalyticsService::class);
    expect($analytics->settledPaymentTrendLast30Days('USD')['transaction_count'])->toBe(0)
        ->and($analytics->settledPaymentTrendLast30Days('USD')['currency'])->toBeNull();

    $this->actingAs($paymentStaff)
        ->get(Dashboard::getUrl())
        ->assertOk()
        ->assertSee('Settled Payments (Last 30 Days)')
        ->assertDontSee('Booking Pipeline (Last 30 Days)')
        ->assertDontSee('Fleet Workload (Next 7 Days)');

    // Create settled USD + LKR transactions and a Failed USD transaction (which must be excluded)
    $booking = Booking::factory()->create();
    PaymentTransaction::create([
        'booking_id' => $booking->id,
        'payment_method' => PaymentMethod::OnlineCard,
        'payment_type' => PaymentType::Full,
        'amount_minor_units' => 15000, // USD 150.00
        'currency' => 'USD',
        'status' => PaymentStatus::Completed,
        'settled_at' => Carbon::now('Asia/Colombo')->subDay(),
        'idempotency_key' => 'pay-chart-usd-settled',
    ]);
    PaymentTransaction::create([
        'booking_id' => $booking->id,
        'payment_method' => PaymentMethod::BankTransfer,
        'payment_type' => PaymentType::Deposit,
        'amount_minor_units' => 4500000, // LKR 45,000.00
        'currency' => 'LKR',
        'status' => PaymentStatus::Completed,
        'settled_at' => Carbon::now('Asia/Colombo')->subDay(),
        'idempotency_key' => 'pay-chart-lkr-settled',
    ]);
    PaymentTransaction::create([
        'booking_id' => $booking->id,
        'payment_method' => PaymentMethod::OnlineCard,
        'payment_type' => PaymentType::Full,
        'amount_minor_units' => 99900,
        'currency' => 'USD',
        'status' => PaymentStatus::Failed,
        'settled_at' => Carbon::now('Asia/Colombo')->subDay(),
        'idempotency_key' => 'pay-chart-usd-failed',
    ]);

    $usdTrend = $analytics->settledPaymentTrendLast30Days('USD');
    $lkrTrend = $analytics->settledPaymentTrendLast30Days('LKR');

    expect($usdTrend['transaction_count'])->toBe(1)
        ->and($usdTrend['total_major'])->toBe(150.0)
        ->and($lkrTrend['transaction_count'])->toBe(1)
        ->and($lkrTrend['total_major'])->toBe(45000.0);
});

test('dashboard and bookings sidebar links navigate without reloading the document', function (): void {
    $owner = User::factory()->create(['is_active' => true, 'app_authentication_secret' => 'mock_totp_owner_dash']);
    $owner->assignRole(Role::OwnerAdmin->value);
    $this->actingAs($owner);

    foreach ([[Dashboard::getUrl(), BookingResource::getUrl()], [BookingResource::getUrl(), Dashboard::getUrl()]] as [$from, $to]) {
        $html = $this->get($from)->assertOk()->getContent();
        preg_match_all('/<a\s[^>]*>/i', $html, $links);
        $matching = array_filter($links[0], fn ($tag) => str_contains($tag, 'href="'.$to.'"') && str_contains($tag, 'wire:navigate'));
        expect($matching)->not->toBeEmpty();
    }
});
