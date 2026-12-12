<?php

declare(strict_types=1);

use App\Domain\Availability\Services\AvailabilityService;
use App\Domain\Booking\DTOs\AirportPickupCriteria;
use App\Domain\Booking\DTOs\AirportTransferCriteria;
use App\Domain\Booking\DTOs\RentCriteria;
use App\Domain\Booking\DTOs\RideCriteria;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\DealStatus;
use App\Domain\Booking\Enums\PromotionDiscountType;
use App\Domain\Booking\Enums\PromotionScope;
use App\Domain\Booking\Enums\PromotionStatus;
use App\Domain\Booking\Enums\ReviewStatus;
use App\Domain\Booking\Services\AirportPickupSuitabilityService;
use App\Domain\Booking\Services\AirportTransferSuitabilityService;
use App\Domain\Booking\Services\RentSuitabilityService;
use App\Domain\Booking\Services\RideSuitabilityService;
use App\Domain\Booking\ServiceType;
use App\Domain\Catalog\Enums\DriverStatus;
use App\Domain\Catalog\Enums\VehicleStatus;
use App\Domain\Catalog\Services\DriverAssignmentService;
use App\Domain\Catalog\Services\DriverService;
use App\Domain\Catalog\Services\ExtraService;
use App\Domain\Catalog\Services\VehicleService;
use App\Domain\Offers\Services\DealCatalogService;
use App\Domain\Offers\Services\ReviewService;
use App\Domain\Pricing\Services\ExchangeRateService;
use App\Domain\Pricing\Services\PricingRuleService;
use App\Domain\Pricing\Services\PromotionResolver;
use App\Domain\Pricing\Services\RentPolicyService;
use App\Models\Booking;
use App\Models\Deal;
use App\Models\Driver;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Vehicle;
use Carbon\Carbon;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StagingSyntheticFixturesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function forceProductionEnvironment(): void
{
    app()->detectEnvironment(fn (): string => 'production');
}

function seedStagingFixturesInNonProd(): void
{
    test()->seed(RoleAndPermissionSeeder::class);

    app(StagingSyntheticFixturesSeeder::class)->run(
        app(VehicleService::class),
        app(DriverService::class),
        app(DriverAssignmentService::class),
        app(ExtraService::class),
        app(PricingRuleService::class),
        app(ExchangeRateService::class),
        app(RentPolicyService::class),
    );
}

it('excludes synthetic deals, promotions, vehicles, drivers, reviews, fx, and staging badges in production while omitting empty sections truthfully', function (): void {
    seedStagingFixturesInNonProd();

    $now = Carbon::parse('2026-12-10 10:00:00', 'Asia/Colombo');
    Carbon::setTestNow($now);

    $synthVehicle = Vehicle::where('internal_fleet_id', 'SYNTH-VEH-01')->firstOrFail();
    $synthBooking = Booking::factory()->create([
        'vehicle_id' => $synthVehicle->id,
        'status' => BookingStatus::Completed,
    ]);
    Review::factory()->featured()->create([
        'booking_id' => $synthBooking->id,
        'traveler_name' => 'SYNTH-TRAVELER-01',
        'review_text' => 'Synthetic review seeded for staging.',
        'status' => ReviewStatus::Published,
    ]);

    forceProductionEnvironment();

    // 1. Domain catalog & pricing resolvers must exclude synthetic records
    $catalog = app(DealCatalogService::class);
    expect($catalog->getPublishedDeals())->toBeEmpty()
        ->and($catalog->getFeaturedDeals())->toBeEmpty()
        ->and($catalog->findPublishedBySlug('synth-colombo-galle-chauffeured-ride'))->toBeNull()
        ->and($catalog->getActivePromotions())->toBeEmpty()
        ->and(app(PromotionResolver::class)->resolve(ServiceType::Ride, null, $now))->toBeNull()
        ->and(app(ReviewService::class)->getFeaturedReviews())->toBeEmpty()
        ->and(app(ReviewService::class)->getPublishedReviews())->toBeEmpty()
        ->and(app(ExchangeRateService::class)->getLatestRate($now))->toBeNull();

    // 2. Public HTTP entry points must exclude all synthetic content & staging ribbons
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('SYNTHETIC')
        ->assertDontSee('Synthetic Chauffeur 01')
        ->assertDontSee('SYNTH-TRAVELER-01')
        ->assertDontSee('Synthetic review seeded for staging.')
        ->assertDontSee('Client review · synthetic demo')
        ->assertDontSee('Curated Deals & Packages')
        ->assertDontSee('Featured Promotions')
        ->assertSee('No verified traveler reviews published yet')
        ->assertDontSee('Meet Our Chauffeurs');

    $this->get(route('deals.index'))
        ->assertOk()
        ->assertDontSee('synth-')
        ->assertDontSee('SYNTHETIC');

    $this->get(route('deals.show', 'synth-colombo-galle-chauffeured-ride'))
        ->assertNotFound();

    $this->withSession(['_token' => 'prod-test-csrf'])
        ->post(route('deals.book', 'synth-colombo-galle-chauffeured-ride'), [
            '_token' => 'prod-test-csrf',
            'travel_date' => $now->copy()->addDays(2)->format('Y-m-d'),
        ])->assertNotFound();

    $this->get(route('services.show', ['service' => ServiceType::Ride->value]))
        ->assertOk()
        ->assertDontSee('Colombo to Galle Coast Chauffeured Charter (Synthetic)');

    $this->get(route('fleet.index'))
        ->assertOk()
        ->assertSee('Fleet verification in progress')
        ->assertDontSee('SYNTHETIC');

    $this->get(route('fleet.show', $synthVehicle))->assertNotFound();

    // 3. All four suitability services & direct hold endpoint must exclude SYNTH-% vehicles
    $pickupTime = $now->copy()->addDays(2)->setTime(10, 0);

    expect(app(RideSuitabilityService::class)->evaluate(new RideCriteria(
        pickupTime: $pickupTime,
        originText: 'Colombo',
        destinationText: 'Galle',
        passengerCount: 2,
        luggageCount: 2,
    ))->suitable)->toBeEmpty();

    expect(app(RentSuitabilityService::class)->evaluate(new RentCriteria(
        pickupDateTime: $pickupTime,
        returnDateTime: $pickupTime->copy()->addDays(2),
        pickupLocationType: 'office',
        pickupLocationText: 'Colombo Hub',
        returnLocationType: 'office',
        returnLocationText: 'Colombo Hub',
        driverAge: 30,
        driverLicenceCountry: 'GB',
        driverLicenceYears: 5,
        hasIdp: true,
        durationDays: 2,
    ))->suitable)->toBeEmpty();

    expect(app(AirportTransferSuitabilityService::class)->evaluate(new AirportTransferCriteria(
        airport: 'CMB',
        flightNumber: 'UL505',
        departureTime: $pickupTime->copy()->addHours(5),
        originText: 'Galle Fort',
        passengerCount: 2,
        luggageCount: 2,
        recommendedPickupTime: $pickupTime,
        chosenPickupTime: $pickupTime,
    ))->suitable)->toBeEmpty();

    expect(app(AirportPickupSuitabilityService::class)->evaluate(new AirportPickupCriteria(
        airport: 'CMB',
        flightNumber: 'UL504',
        arrivalTime: $pickupTime,
        destinationText: 'Colombo',
        passengerCount: 2,
        luggageCount: 2,
    ))->suitable)->toBeEmpty();

    // Attempting to POST hold for a SYNTH-% vehicle in production is rejected
    $holdAttempt = $this->withSession([
        '_token' => 'prod-test-csrf',
        'ride_criteria' => new RideCriteria(
            pickupTime: $pickupTime,
            originText: 'Colombo',
            destinationText: 'Galle',
            passengerCount: 2,
            luggageCount: 2,
        ),
    ])->post(route('booking.ride.hold'), [
        '_token' => 'prod-test-csrf',
        'vehicle_id' => $synthVehicle->id,
    ]);
    $holdAttempt->assertRedirect(route('booking.ride.vehicles'))
        ->assertSessionHas('error');
    expect(app(AvailabilityService::class)->getConflictingBlocks(
        $synthVehicle,
        $pickupTime,
        $pickupTime->copy()->addHours(3),
        ServiceType::Ride,
    ))->toBeEmpty();
});

it('serves verified production deals, promotions, vehicles, drivers, and reviews while continuing to block synthetic records', function (): void {
    seedStagingFixturesInNonProd();

    $now = Carbon::parse('2026-12-10 10:00:00', 'Asia/Colombo');
    Carbon::setTestNow($now);

    $realVehicle = Vehicle::factory()->create([
        'internal_fleet_id' => 'PROD-VEH-01',
        'public_name' => 'Verified Coast Cruiser',
        'make' => 'Toyota',
        'model' => 'Camry',
        'status' => VehicleStatus::Active,
        'eligible_for_ride' => true,
        'eligible_for_pickup' => true,
        'eligible_for_transfer' => true,
        'eligible_for_rent' => true,
    ]);
    $realDriver = Driver::factory()->create([
        'public_name' => 'Verified Chauffeur Nimal',
        'full_name' => 'Nimal Fernando',
        'status' => DriverStatus::Active,
    ]);
    app(DriverAssignmentService::class)->assignPermanentDriver($realVehicle, $realDriver, $now->copy()->subDay());

    $realPromo = Promotion::factory()->create([
        'code' => 'PROD-COAST-10',
        'name' => 'Coast Early Offer',
        'scope' => PromotionScope::Service,
        'service_type' => ServiceType::Ride,
        'discount_type' => PromotionDiscountType::PercentageBasisPoints,
        'discount_value' => 1000,
        'currency' => 'USD',
        'status' => PromotionStatus::Active,
    ]);
    Deal::factory()->featured()->create([
        'slug' => 'verified-galle-day-route',
        'title' => 'Verified Galle Coastal Day Route',
        'service_type' => ServiceType::Ride,
        'status' => DealStatus::Published,
        'promotion_id' => $realPromo->id,
    ]);

    $realBooking = Booking::factory()->create([
        'vehicle_id' => $realVehicle->id,
        'status' => BookingStatus::Completed,
    ]);
    Review::factory()->featured()->create([
        'booking_id' => $realBooking->id,
        'traveler_name' => 'Verified Guest Maya',
        'review_text' => 'Smooth pickup and exact vehicle provided.',
        'verified_trip' => true,
        'status' => ReviewStatus::Published,
    ]);

    forceProductionEnvironment();

    $home = $this->get(route('home'))->assertOk();
    $home->assertViewHas('catalogDeals', fn ($deals) => $deals->pluck('slug')->contains('verified-galle-day-route'))
        ->assertViewHas('featuredPromotions', fn ($promos) => $promos->pluck('code')->contains('PROD-COAST-10'))
        ->assertViewHas('verifiedVehicles', fn ($vehicles) => $vehicles->pluck('internal_fleet_id')->contains('PROD-VEH-01'))
        ->assertViewHas('verifiedDrivers', fn ($drivers) => $drivers->pluck('public_name')->contains('Verified Chauffeur Nimal'))
        ->assertViewHas('featuredReviews', fn ($reviews) => $reviews->pluck('traveler_name')->contains('Verified Guest Maya'))
        ->assertSee('Verified Galle Coastal Day Route')
        ->assertSee('Coast Early Offer')
        ->assertSee('Verified Chauffeur Nimal')
        ->assertSee('Verified Guest Maya')
        ->assertSee('Verified Guest Maya')
        ->assertDontSee('SYNTHETIC')
        ->assertDontSee('Synthetic Chauffeur');
});
