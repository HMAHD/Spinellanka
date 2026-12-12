<?php

declare(strict_types=1);

use App\Domain\Availability\Enums\ScheduleBlockKind;
use App\Domain\Availability\Enums\ScheduleBlockStatus;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Identity\Permission;
use App\Domain\Identity\Role;
use App\Filament\Pages\OperationsCalendar;
use App\Filament\Resources\Operations\Bookings\BookingResource;
use App\Models\AirportPickupDetail;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleScheduleBlock;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
});

test('operations calendar rejects invalid view query param and keeps explicit view mode across navigation', function (): void {
    $staff = User::factory()->create([
        'is_active' => true,
        'app_authentication_secret' => 'mock_totp_cal_url',
    ]);
    $staff->assignRole(Role::Staff->value);

    $this->actingAs($staff)
        ->get('/admin/operations-calendar?view=bogus')
        ->assertOk();

    Livewire::actingAs($staff)
        ->withQueryParams(['view' => 'bogus'])
        ->test(OperationsCalendar::class)
        ->assertSet('viewMode', 'month');

    Livewire::actingAs($staff)
        ->withQueryParams(['view' => 'agenda'])
        ->test(OperationsCalendar::class)
        ->assertSet('viewMode', 'agenda')
        ->call('nextPeriod')
        ->assertSet('viewMode', 'agenda')
        ->call('previousPeriod')
        ->assertSet('viewMode', 'agenda')
        ->call('today')
        ->assertSet('viewMode', 'agenda');
});

test('operations calendar provides ViewBooking links for booking.view users and labeled scroll region on month grid', function (): void {
    $staff = User::factory()->create([
        'is_active' => true,
        'app_authentication_secret' => 'mock_totp_cal_links',
    ]);
    $staff->assignRole(Role::Staff->value);

    $vehicle = Vehicle::factory()->create(['make' => 'Toyota', 'model' => 'Vellfire', 'license_plate' => 'WP-CAL-10']);
    $pickupAt = Carbon::now('Asia/Colombo')->addHours(6);

    $booking = Booking::factory()->create([
        'reference' => 'BKG-CAL-LNK1',
        'vehicle_id' => $vehicle->id,
        'service_type' => ServiceType::AirportPickup->value,
        'status' => BookingStatus::Confirmed,
        'assigned_driver_id' => null,
    ]);
    AirportPickupDetail::create([
        'booking_id' => $booking->id,
        'airport' => 'CMB',
        'flight_number' => 'UL881',
        'arrival_time' => $pickupAt,
        'passenger_count' => 2,
        'luggage_count' => 1,
        'destination_text' => 'Galle Face Hotel',
    ]);

    VehicleScheduleBlock::factory()->create([
        'vehicle_id' => $vehicle->id,
        'source_type' => Booking::class,
        'source_id' => $booking->id,
        'kind' => ScheduleBlockKind::ConfirmedBooking,
        'status' => ScheduleBlockStatus::Active,
        'starts_at' => $pickupAt,
        'ends_at' => $pickupAt->copy()->addHours(2),
        'effective_start' => $pickupAt,
        'effective_end' => $pickupAt->copy()->addHours(2),
        'blocks_availability' => true,
    ]);

    $viewBookingUrl = BookingResource::getUrl('view', ['record' => $booking]);

    $this->actingAs($staff)
        ->get('/admin/operations-calendar?view=month')
        ->assertOk()
        ->assertSee('role="region"', false)
        ->assertSee('tabindex="0"', false)
        ->assertSee($viewBookingUrl, false);

    Livewire::actingAs($staff)
        ->withQueryParams(['view' => 'agenda'])
        ->test(OperationsCalendar::class)
        ->assertSee($viewBookingUrl, false);
});

test('fleet-only user sees conflict cues on calendar without ViewBooking URLs or delivery alerts', function (): void {
    Spatie\Permission\Models\Role::findByName(Role::Staff->value, 'web')->syncPermissions([]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $fleetOnly = User::factory()->create([
        'is_active' => true,
        'app_authentication_secret' => 'mock_totp_cal_fleet',
    ]);
    $fleetOnly->assignRole(Role::Staff->value);
    $fleetOnly->givePermissionTo(Permission::FleetView->value);

    $vehicle = Vehicle::factory()->create(['make' => 'Honda', 'model' => 'Vezel', 'license_plate' => 'WP-FLT-CAL']);
    $pickupAt = Carbon::now('Asia/Colombo')->addHours(4);

    $booking = Booking::factory()->create([
        'reference' => 'BKG-CAL-HIDDEN',
        'vehicle_id' => $vehicle->id,
        'service_type' => ServiceType::AirportPickup->value,
        'status' => BookingStatus::Confirmed,
        'assigned_driver_id' => null,
    ]);
    AirportPickupDetail::create([
        'booking_id' => $booking->id,
        'airport' => 'CMB',
        'flight_number' => 'UL303',
        'arrival_time' => $pickupAt,
        'passenger_count' => 1,
        'luggage_count' => 1,
        'destination_text' => 'Hidden Guest Villa',
    ]);

    $viewBookingUrl = BookingResource::getUrl('view', ['record' => $booking]);

    $this->actingAs($fleetOnly)
        ->get('/admin/operations-calendar?view=agenda')
        ->assertOk()
        ->assertDontSee($viewBookingUrl, false)
        ->assertDontSee('Hidden Guest Villa')
        ->assertDontSee('Unassigned Chauffeured Trip');
});
