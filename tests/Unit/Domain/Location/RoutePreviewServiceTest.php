<?php

declare(strict_types=1);

use App\Domain\Location\Contracts\PlaceSearchContract;
use App\Domain\Location\Contracts\RouteEstimateContract;
use App\Domain\Location\DTOs\LocationCoordinate;
use App\Domain\Location\DTOs\PlaceSearchResult;
use App\Domain\Location\DTOs\RouteEstimateResult;
use App\Domain\Location\Services\NullPlaceSearchService;
use App\Domain\Location\Services\NullRouteEstimateService;
use App\Domain\Location\Services\RoutePreviewService;

it('prioritizes explicit coordinates over place id and exact known-label match', function (): void {
    $placeSearch = Mockery::mock(PlaceSearchContract::class);
    $placeSearch->shouldNotReceive('getDetails');
    $placeSearch->shouldNotReceive('search');

    $routeEstimate = Mockery::mock(RouteEstimateContract::class);
    $routeEstimate->shouldReceive('estimateRoute')
        ->once()
        ->withArgs(function (LocationCoordinate $origin, LocationCoordinate $destination, array $waypoints): bool {
            return abs($origin->latitude - 6.912345) < 0.00001
                && abs($origin->longitude - 79.856789) < 0.00001
                && abs($destination->latitude - 6.0329) < 0.00001
                && abs($destination->longitude - 80.2168) < 0.00001
                && $waypoints === [];
        })
        ->andReturn(new RouteEstimateResult(120.5, 135.0, ['provider' => 'google_routes_v2'], 'poly_outbound'));

    $service = new RoutePreviewService($placeSearch, $routeEstimate);

    $result = $service->resolve([
        ['label' => 'Custom Pin Origin', 'place_id' => 'ignored_when_pinned', 'latitude' => 6.912345, 'longitude' => 79.856789],
        ['label' => 'Galle Fort', 'place_id' => null, 'latitude' => 6.0329, 'longitude' => 80.2168],
    ]);

    expect($result->state)->toBe('ready')
        ->and($result->unresolvedIndexes)->toBe([])
        ->and($result->outbound?->encodedPolyline)->toBe('poly_outbound')
        ->and($result->toPersistenceArray()['approximate'] ?? null)->toBeFalse();
});

it('resolves valid place_id and exact normalized known-label matches, returning partial state on ambiguous text', function (): void {
    $service = new RoutePreviewService(new NullPlaceSearchService, new NullRouteEstimateService);

    // 1. Place ID + exact mainText match -> resolves cleanly as approximate (Null service)
    $approx = $service->resolve([
        ['label' => 'Airport', 'place_id' => 'cmb_airport'],
        ['label' => 'Mirissa Beach'],
    ]);

    expect($approx->state)->toBe('approximate')
        ->and($approx->unresolvedIndexes)->toBe([])
        ->and($approx->points[0]['resolved'])->toBeTrue()
        ->and($approx->points[1]['resolved'])->toBeTrue()
        ->and($approx->outbound?->encodedPolyline)->toBeNull()
        ->and($approx->toResponseArray()['outbound']['approximate'] ?? null)->toBeTrue();

    // 2. Unresolved/ambiguous free text -> partial state without guessing
    $partial = $service->resolve([
        ['label' => 'Bandaranaike International Airport (CMB)'],
        ['label' => 'Blue Gate near Galle Harbour'],
    ]);

    expect($partial->state)->toBe('partial')
        ->and($partial->unresolvedIndexes)->toBe([1])
        ->and($partial->points[0]['resolved'])->toBeTrue()
        ->and($partial->points[1]['resolved'])->toBeFalse()
        ->and($partial->outbound)->toBeNull()
        ->and($partial->toPersistenceArray())->toBeNull();
});

it('preserves ordered waypoints and builds reverse return leg separately', function (): void {
    $placeSearch = new NullPlaceSearchService;
    $routeEstimate = Mockery::mock(RouteEstimateContract::class);

    // Outbound: CMB -> Kandy -> Galle
    $routeEstimate->shouldReceive('estimateRoute')
        ->once()
        ->withArgs(function (LocationCoordinate $o, LocationCoordinate $d, array $wp): bool {
            return abs($o->latitude - 7.1808) < 0.001
                && count($wp) === 2
                && abs($wp[0]->latitude - 7.2906) < 0.001 // Kandy
                && abs($wp[1]->latitude - 6.0329) < 0.001 // Galle
                && abs($d->latitude - 5.9482) < 0.001; // Mirissa
        })
        ->andReturn(new RouteEstimateResult(240.0, 310.0, ['provider' => 'google_routes_v2'], 'poly_out'));

    // Return: Mirissa -> Galle -> Kandy -> CMB (reversed!)
    $routeEstimate->shouldReceive('estimateRoute')
        ->once()
        ->withArgs(function (LocationCoordinate $o, LocationCoordinate $d, array $wp): bool {
            return abs($o->latitude - 5.9482) < 0.001
                && count($wp) === 2
                && abs($wp[0]->latitude - 6.0329) < 0.001 // Galle first on return
                && abs($wp[1]->latitude - 7.2906) < 0.001 // Kandy second on return
                && abs($d->latitude - 7.1808) < 0.001; // CMB
        })
        ->andReturn(new RouteEstimateResult(245.0, 320.0, ['provider' => 'google_routes_v2'], 'poly_ret'));

    $service = new RoutePreviewService($placeSearch, $routeEstimate);

    $result = $service->resolve([
        ['label' => 'CMB', 'place_id' => 'cmb_airport'],
        ['label' => 'Kandy', 'place_id' => 'kandy_city'],
        ['label' => 'Galle', 'place_id' => 'galle_fort'],
        ['label' => 'Mirissa', 'place_id' => 'mirissa_beach'],
    ], returnToOrigin: true);

    expect($result->state)->toBe('ready')
        ->and($result->outbound?->encodedPolyline)->toBe('poly_out')
        ->and($result->return?->encodedPolyline)->toBe('poly_ret')
        ->and($result->return?->distanceKm)->toBe(245.0);
});

it('produces stable fingerprints insensitive to whitespace/waiting time and sensitive to label, pin, order, and return', function (): void {
    $service = new RoutePreviewService(new NullPlaceSearchService, new NullRouteEstimateService);

    $base = $service->fingerprint([
        ['label' => ' Colombo Fort ', 'place_id' => ' colombo_fort ', 'latitude' => 6.9344004, 'longitude' => 79.8428001],
        ['label' => 'Galle Fort', 'place_id' => null, 'latitude' => 6.0329, 'longitude' => 80.2168],
    ], false);

    $equivalent = $service->fingerprint([
        ['label' => 'Colombo Fort', 'place_id' => 'colombo_fort', 'latitude' => 6.934400, 'longitude' => 79.842800],
        ['label' => 'Galle Fort', 'place_id' => '', 'latitude' => 6.0329, 'longitude' => 80.2168],
    ], false);

    $changedLabel = $service->fingerprint([
        ['label' => 'Pettah Market', 'place_id' => 'colombo_fort', 'latitude' => 6.9344, 'longitude' => 79.8428],
        ['label' => 'Galle Fort', 'place_id' => null, 'latitude' => 6.0329, 'longitude' => 80.2168],
    ], false);

    $changedReturn = $service->fingerprint([
        ['label' => 'Colombo Fort', 'place_id' => 'colombo_fort', 'latitude' => 6.9344, 'longitude' => 79.8428],
        ['label' => 'Galle Fort', 'place_id' => null, 'latitude' => 6.0329, 'longitude' => 80.2168],
    ], true);

    expect($base)->toBe($equivalent)
        ->and($base)->not->toBe($changedLabel)
        ->and($base)->not->toBe($changedReturn);
});

it('rejects ambiguous multiple exact search matches instead of guessing', function (): void {
    $placeSearch = Mockery::mock(PlaceSearchContract::class);
    $placeSearch->shouldReceive('search')->twice()->andReturn([
        new PlaceSearchResult('p1', 'Lake House, Colombo', new LocationCoordinate(6.93, 79.85), 'Lake House'),
        new PlaceSearchResult('p2', 'Lake House, Kandy', new LocationCoordinate(7.29, 80.63), 'Lake House'),
    ]);

    $service = new RoutePreviewService($placeSearch, new NullRouteEstimateService);

    $result = $service->resolve([
        ['label' => 'Lake House'],
        ['label' => 'Lake House'],
    ]);

    expect($result->state)->toBe('partial')
        ->and($result->unresolvedIndexes)->toBe([0, 1]);
});
