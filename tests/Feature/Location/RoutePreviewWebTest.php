<?php

declare(strict_types=1);

use App\Domain\Location\Contracts\PlaceSearchContract;
use App\Domain\Location\Contracts\RouteEstimateContract;
use App\Domain\Location\DTOs\LocationCoordinate;
use App\Domain\Location\DTOs\PlaceSearchResult;
use App\Domain\Operations\Services\ProviderReadinessService;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    RateLimiter::clear('location-search:127.0.0.1');
    RateLimiter::clear('route-preview:127.0.0.1');
});

it('rejects GET and invalid location search inputs and caps results at six safe records', function (): void {
    $this->get('/location/search')->assertStatus(405);

    $this->postJson(route('location.search'), ['query' => 'ab'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['query']);

    $this->postJson(route('location.search'), ['query' => str_repeat('a', 201)])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['query']);

    $this->postJson(route('location.search'), [
        'query' => 'Colombo',
        'extra_field' => 'unexpected',
    ])->assertStatus(422);

    $many = [];
    for ($i = 1; $i <= 9; $i++) {
        $many[] = new PlaceSearchResult(
            placeId: "place_{$i}",
            formattedAddress: "Spot {$i}, Sri Lanka",
            coordinate: new LocationCoordinate(6.9 + ($i * 0.01), 79.85),
            mainText: "Spot {$i}",
            secondaryText: 'Sri Lanka',
        );
    }

    $mockSearch = Mockery::mock(PlaceSearchContract::class);
    $mockSearch->shouldReceive('search')->once()->andReturn($many);
    $this->app->instance(PlaceSearchContract::class, $mockSearch);

    $res = $this->postJson(route('location.search'), ['query' => 'Spot'])
        ->assertOk()
        ->assertJsonCount(6, 'results');

    $first = $res->json('results.0');
    expect($first)->toHaveKeys([
        'place_id',
        'formatted_address',
        'main_text',
        'secondary_text',
        'latitude',
        'longitude',
    ]);
});

it('throttles location search at 30 requests per minute independently', function (): void {
    for ($i = 0; $i < 30; $i++) {
        $this->postJson(route('location.search'), ['query' => 'Colombo'])
            ->assertOk();
    }

    $this->postJson(route('location.search'), ['query' => 'Colombo'])
        ->assertStatus(429);
});

it('validates route preview service rules, rejects unexpected device/token fields, and writes zero db rows', function (): void {
    // Rejects unexpected device / contact / token fields
    $this->postJson(route('route.preview'), [
        'service_type' => 'ride',
        'points' => [
            ['label' => 'Colombo Fort', 'place_id' => 'colombo_fort'],
            ['label' => 'Galle Fort', 'place_id' => 'galle_fort'],
        ],
        'device_latitude' => 6.9,
    ])->assertStatus(422);

    // Rejects unpaired coordinate
    $this->postJson(route('route.preview'), [
        'service_type' => 'ride',
        'points' => [
            ['label' => 'Pin', 'latitude' => 6.9],
            ['label' => 'Galle Fort'],
        ],
    ])->assertStatus(422);

    // Rejects out-of-range latitude
    $this->postJson(route('route.preview'), [
        'service_type' => 'ride',
        'points' => [
            ['label' => 'Pin', 'latitude' => 95.0, 'longitude' => 79.8],
            ['label' => 'Galle Fort'],
        ],
    ])->assertStatus(422);

    // Rejects return_to_origin on non-Ride service
    $this->postJson(route('route.preview'), [
        'service_type' => 'airport_transfer',
        'return_to_origin' => true,
        'points' => [
            ['label' => 'Galle Fort', 'place_id' => 'galle_fort'],
            ['label' => 'CMB Airport', 'place_id' => 'cmb_airport'],
        ],
    ])->assertStatus(422);

    // Rejects Rent driving route calculation
    $estimateMock = Mockery::mock(RouteEstimateContract::class);
    $estimateMock->shouldNotReceive('estimateRoute');
    $this->app->instance(RouteEstimateContract::class, $estimateMock);

    $rentRes = $this->postJson(route('route.preview'), [
        'service_type' => 'rent',
        'points' => [
            ['label' => 'Colombo Hub', 'latitude' => 6.9344, 'longitude' => 79.8428],
            ['label' => 'Colombo Hub', 'latitude' => 6.9344, 'longitude' => 79.8428],
        ],
    ])->assertOk();

    expect($rentRes->json('outbound'))->toBeNull()
        ->and($rentRes->json('return'))->toBeNull()
        ->and(Booking::count())->toBe(0);
});

it('stores latest ride preview in session, degrades provider failure to 200 unavailable, and throttles at 10 per minute', function (): void {
    $bookingCountBefore = Booking::count();

    $okRes = $this->postJson(route('route.preview'), [
        'service_type' => 'ride',
        'return_to_origin' => false,
        'points' => [
            ['label' => 'Colombo Fort / Galle Face', 'place_id' => 'colombo_fort'],
            ['label' => 'Galle Fort Heritage Area', 'place_id' => 'galle_fort'],
        ],
    ])->assertOk()
        ->assertJsonPath('state', 'approximate')
        ->assertJsonPath('outbound.approximate', true);

    expect(session('ride_route_preview.fingerprint'))->toBe($okRes->json('fingerprint'))
        ->and(Booking::count())->toBe($bookingCountBefore);

    // Provider failure stays HTTP 200 with state: unavailable
    $failingEstimate = Mockery::mock(RouteEstimateContract::class);
    $failingEstimate->shouldReceive('estimateRoute')->andReturn(null);
    $this->app->instance(RouteEstimateContract::class, $failingEstimate);

    $this->postJson(route('route.preview'), [
        'service_type' => 'ride',
        'points' => [
            ['label' => 'Colombo Fort', 'place_id' => 'colombo_fort'],
            ['label' => 'Galle Fort', 'place_id' => 'galle_fort'],
        ],
    ])->assertOk()
        ->assertJsonPath('state', 'unavailable');

    // Remaining 8 requests before 429 threshold
    for ($i = 0; $i < 8; $i++) {
        $this->postJson(route('route.preview'), [
            'service_type' => 'ride',
            'points' => [
                ['label' => 'Colombo Fort', 'place_id' => 'colombo_fort'],
                ['label' => 'Galle Fort', 'place_id' => 'galle_fort'],
            ],
        ])->assertOk();
    }

    $this->postJson(route('route.preview'), [
        'service_type' => 'ride',
        'points' => [
            ['label' => 'Colombo Fort', 'place_id' => 'colombo_fort'],
            ['label' => 'Galle Fort', 'place_id' => 'galle_fort'],
        ],
    ])->assertStatus(429);
});

it('defaults map_tiles config to OSM standard and separates Map tiles from Maps & Routes in ProviderReadinessService', function (): void {
    expect(config('services.map_tiles.provider'))->toBe('osm_standard')
        ->and(config('services.map_tiles.url'))->toBe('https://tile.openstreetmap.org/{z}/{x}/{y}.png')
        ->and((int) config('services.map_tiles.max_zoom'))->toBe(19)
        ->and((string) config('services.map_tiles.attribution'))->toContain('openstreetmap.org');

    /** @var ProviderReadinessService $readiness */
    $readiness = app(ProviderReadinessService::class);

    $defaultRows = collect($readiness->evaluateAll())->keyBy('capability');
    expect($defaultRows->has('Map tiles'))->toBeTrue()
        ->and($defaultRows->has('Maps & Routes'))->toBeTrue()
        ->and($defaultRows['Map tiles']['state'])->toBe('Best-effort Fallback (No SLA)');

    Config::set('services.map_tiles.provider', 'none');
    $noneRows = collect($readiness->evaluateAll())->keyBy('capability');
    expect($noneRows['Map tiles']['state'])->toBe('Disabled');

    Config::set('services.map_tiles.provider', 'custom');
    Config::set('services.map_tiles.url', 'https://tiles.spinellanka.example/{z}/{x}/{y}.png');
    Config::set('services.map_tiles.attribution', 'Custom Maps');
    $customRows = collect($readiness->evaluateAll())->keyBy('capability');
    expect($customRows['Map tiles']['state'])->toBe('Configured');

    // Incomplete custom provider degrades cleanly to Disabled
    Config::set('services.map_tiles.attribution', '');
    $incompleteCustom = collect($readiness->evaluateAll())->keyBy('capability');
    expect($incompleteCustom['Map tiles']['state'])->toBe('Disabled');
});
