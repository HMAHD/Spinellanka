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
use App\Filament\Pages\OperationsCalendar;
use App\Models\AirportPickupDetail;
use App\Models\Booking;
use App\Models\MessageDelivery;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleScheduleBlock;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
});

test('fleet-only calendar viewer receives bounded conflict alerts only and zero delivery or customer alert leakage', function (): void {
    Spatie\Permission\Models\Role::findByName(Role::Staff->value, 'web')->syncPermissions([]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $fleetOnly = User::factory()->create([
        'is_active' => true,
        'app_authentication_secret' => 'mock_totp_fleet_only',
    ]);
    $fleetOnly->assignRole(Role::Staff->value);
    $fleetOnly->givePermissionTo(Permission::FleetView->value);

    $vehicle = Vehicle::factory()->create(['make' => 'Toyota', 'model' => 'KDH', 'license_plate' => 'WP-FLT-01']);
    $now = Carbon::now('Asia/Colombo')->addHours(2);

    VehicleScheduleBlock::factory()->create([
        'vehicle_id' => $vehicle->id,
        'kind' => ScheduleBlockKind::ConfirmedBooking,
        'status' => ScheduleBlockStatus::Active,
        'starts_at' => $now,
        'ends_at' => $now->copy()->addHours(2),
        'effective_start' => $now,
        'effective_end' => $now->copy()->addHours(2),
        'blocks_availability' => true,
    ]);
    VehicleScheduleBlock::factory()->create([
        'vehicle_id' => $vehicle->id,
        'kind' => ScheduleBlockKind::Maintenance,
        'status' => ScheduleBlockStatus::Active,
        'starts_at' => $now->copy()->addMinutes(30),
        'ends_at' => $now->copy()->addHours(3),
        'effective_start' => $now->copy()->addMinutes(30),
        'effective_end' => $now->copy()->addHours(3),
        'blocks_availability' => true,
    ]);

    $unassignedBooking = Booking::factory()->create([
        'reference' => 'BKG-PRIVACY-TRIP',
        'vehicle_id' => $vehicle->id,
        'service_type' => ServiceType::AirportPickup->value,
        'status' => BookingStatus::Confirmed,
        'assigned_driver_id' => null,
    ]);
    AirportPickupDetail::create([
        'booking_id' => $unassignedBooking->id,
        'airport' => 'CMB',
        'flight_number' => 'UL505',
        'arrival_time' => $now->copy()->addHours(5),
        'passenger_count' => 2,
        'luggage_count' => 2,
        'destination_text' => 'Private Guest Hotel',
    ]);

    MessageDelivery::factory()->create([
        'booking_id' => $unassignedBooking->id,
        'channel' => MessageChannel::Email,
        'status' => MessageDeliveryStatus::Failed,
        'recipient_identifier' => 'private.traveler@example.com',
        'last_error_message' => 'RAW_SMTP_ERROR_550',
    ]);

    $this->actingAs($fleetOnly);

    $page = app(OperationsCalendar::class);
    $page->mount();
    $viewData = $page->getViewData();

    $categories = collect($viewData['alerts'])->pluck('category')->unique()->values()->all();

    expect($categories)->toBe(['conflict']);

    $this->get('/admin/operations-calendar')
        ->assertOk()
        ->assertSee('Schedule Conflict')
        ->assertDontSee('private.traveler@example.com')
        ->assertDontSee('RAW_SMTP_ERROR_550')
        ->assertDontSee('Message Delivery Failed')
        ->assertDontSee('Unassigned Chauffeured Trip');
});
