<?php

declare(strict_types=1);

use App\Domain\Availability\Enums\HoldStatus;
use App\Domain\Booking\DTOs\AirportPickupCriteria;
use App\Domain\Booking\DTOs\AirportTransferCriteria;
use App\Domain\Booking\DTOs\RentCriteria;
use App\Domain\Booking\DTOs\RideCriteria;
use App\Domain\Booking\ServiceType;
use App\Domain\Catalog\Enums\DriverStatus;
use App\Domain\Catalog\Enums\VehicleStatus;
use App\Domain\Catalog\Services\DriverAssignmentService;
use App\Models\BookingHold;
use App\Models\Driver;
use App\Models\PricingRule;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

function setupHoldVehicle(Carbon $start): Vehicle
{
    $vehicle = Vehicle::factory()->create([
        'status' => VehicleStatus::Active,
        'eligible_for_ride' => true,
        'eligible_for_rent' => true,
        'eligible_for_transfer' => true,
        'eligible_for_pickup' => true,
    ]);
    $driver = Driver::factory()->create(['status' => DriverStatus::Active]);
    app(DriverAssignmentService::class)->assignPermanentDriver($vehicle, $driver, $start->copy()->subDays(2));

    foreach (ServiceType::cases() as $serviceType) {
        PricingRule::factory()->create([
            'vehicle_id' => $vehicle->id,
            'service_type' => $serviceType,
        ]);
    }

    return $vehicle;
}

it('enforces csrf protection and rejects GET on hold release endpoints across all services', function (string $slug): void {
    $this->get("/booking/{$slug}/hold/release")->assertMethodNotAllowed();

    $route = Route::getRoutes()->getByName("booking.{$slug}.hold.release");
    expect($route)->not->toBeNull()
        ->and($route->methods())->toContain('POST')
        ->and($route->methods())->not->toContain('GET')
        ->and($route->gatherMiddleware())->toContain('web');

    // Outside PHPUnit's unit-test CSRF bypass (production env), missing token fails with 419
    app()->detectEnvironment(fn (): string => 'production');
    $this->post("/booking/{$slug}/hold/release")->assertStatus(419);
})->with(['ride', 'rent', 'airport-transfer', 'airport-pickup']);

it('releases session-owned holds idempotently across all four booking services including two-leg rides', function (): void {
    $now = Carbon::parse('2026-12-10 09:00:00', 'Asia/Colombo');
    Carbon::setTestNow($now);
    $pickup = $now->copy()->addDays(3)->setTime(10, 0);
    $vehicle = setupHoldVehicle($now);

    // 1. Ride with return leg (releases both outbound and return holds atomically)
    $rideCriteria = new RideCriteria(
        pickupTime: $pickup,
        originText: 'Colombo',
        destinationText: 'Kandy',
        passengerCount: 2,
        luggageCount: 2,
        hasReturn: true,
        returnPickupTime: $pickup->copy()->addHours(10),
    );
    $this->withSession(['ride_criteria' => $rideCriteria])
        ->post(route('booking.ride.hold'), ['vehicle_id' => $vehicle->id])
        ->assertRedirect(route('booking.ride.contact'));

    expect(BookingHold::where('status', HoldStatus::Active)->count())->toBe(2);

    $this->post(route('booking.ride.hold.release'))
        ->assertRedirect(route('booking.ride.vehicles'))
        ->assertSessionMissing('ride_hold');
    expect(BookingHold::where('status', HoldStatus::Active)->count())->toBe(0);

    // Idempotent second call succeeds cleanly without errors
    $this->post(route('booking.ride.hold.release'))
        ->assertRedirect(route('booking.ride.vehicles'));

    // 2. Rent
    $rentCriteria = new RentCriteria(
        pickupDateTime: $pickup->copy()->addDays(2),
        returnDateTime: $pickup->copy()->addDays(4),
        pickupLocationType: 'office',
        pickupLocationText: 'Colombo Hub',
        returnLocationType: 'office',
        returnLocationText: 'Colombo Hub',
        driverAge: 30,
        driverLicenceCountry: 'LK',
        driverLicenceYears: 5,
        hasIdp: true,
        durationDays: 2,
    );
    $this->withSession(['rent_criteria' => $rentCriteria])
        ->post(route('booking.rent.hold'), ['vehicle_id' => $vehicle->id])
        ->assertRedirect(route('booking.rent.contact'));
    expect(BookingHold::where('status', HoldStatus::Active)->count())->toBe(1);

    $this->post(route('booking.rent.hold.release'))
        ->assertRedirect(route('booking.rent.vehicles'))
        ->assertSessionMissing('rent_hold');
    expect(BookingHold::where('status', HoldStatus::Active)->count())->toBe(0);

    // 3. Airport Transfer
    $transferCriteria = new AirportTransferCriteria(
        airport: 'CMB',
        flightNumber: 'UL505',
        departureTime: $pickup->copy()->addDays(5)->addHours(5),
        originText: 'Galle Fort',
        passengerCount: 2,
        luggageCount: 2,
        recommendedPickupTime: $pickup->copy()->addDays(5),
        chosenPickupTime: $pickup->copy()->addDays(5),
    );
    $this->withSession(['airport_transfer_criteria' => $transferCriteria])
        ->post(route('booking.airport-transfer.hold'), ['vehicle_id' => $vehicle->id])
        ->assertRedirect(route('booking.airport-transfer.contact'));
    expect(BookingHold::where('status', HoldStatus::Active)->count())->toBe(1);

    $this->post(route('booking.airport-transfer.hold.release'))
        ->assertRedirect(route('booking.airport-transfer.vehicles'))
        ->assertSessionMissing('airport_transfer_hold');
    expect(BookingHold::where('status', HoldStatus::Active)->count())->toBe(0);

    // 4. Airport Pickup
    $pickupCriteria = new AirportPickupCriteria(
        airport: 'CMB',
        flightNumber: 'UL504',
        arrivalTime: $pickup->copy()->addDays(7),
        destinationText: 'Colombo',
        passengerCount: 2,
        luggageCount: 2,
    );
    $this->withSession(['airport_pickup_criteria' => $pickupCriteria])
        ->post(route('booking.airport-pickup.hold'), ['vehicle_id' => $vehicle->id])
        ->assertRedirect(route('booking.airport-pickup.contact'));
    expect(BookingHold::where('status', HoldStatus::Active)->count())->toBe(1);

    $this->post(route('booking.airport-pickup.hold.release'))
        ->assertRedirect(route('booking.airport-pickup.vehicles'))
        ->assertSessionMissing('airport_pickup_hold');
    expect(BookingHold::where('status', HoldStatus::Active)->count())->toBe(0);
});

it('prevents a different session from releasing another travelers hold even with forged payload fields', function (): void {
    $now = Carbon::parse('2026-12-10 09:00:00', 'Asia/Colombo');
    Carbon::setTestNow($now);
    $pickup = $now->copy()->addDays(3)->setTime(10, 0);
    $vehicle = setupHoldVehicle($now);

    $rideCriteria = new RideCriteria(
        pickupTime: $pickup,
        originText: 'Colombo',
        destinationText: 'Galle',
        passengerCount: 2,
        luggageCount: 2,
    );

    // Traveler A creates a hold in Session A
    $this->withSession(['ride_criteria' => $rideCriteria])
        ->post(route('booking.ride.hold'), ['vehicle_id' => $vehicle->id])
        ->assertRedirect(route('booking.ride.contact'));

    $holdA = session('ride_hold');
    $activeHoldRecord = BookingHold::findOrFail($holdA['hold_id']);
    expect($activeHoldRecord->status)->toBe(HoldStatus::Active);

    // Clear session (simulating Traveler B's distinct browser session) and POST with Traveler A's token/hold_id in body
    $this->flushSession();

    $this->post(route('booking.ride.hold.release'), [
        'plain_token' => $holdA['plain_token'],
        'hold_id' => $holdA['hold_id'],
        'token' => $holdA['plain_token'],
    ])->assertRedirect(route('booking.ride'));

    $activeHoldRecord->refresh();
    expect($activeHoldRecord->status)->toBe(HoldStatus::Active);
});
