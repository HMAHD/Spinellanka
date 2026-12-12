<?php

declare(strict_types=1);

use App\Domain\Location\DTOs\LocationCoordinate;
use App\Domain\Location\Services\NullRouteEstimateService;

it('sums sequential legs for ordered waypoints and leaves encodedPolyline null', function (): void {
    $service = new NullRouteEstimateService;

    $colombo = new LocationCoordinate(6.9344, 79.8428);
    $kandy = new LocationCoordinate(7.2906, 80.6337);
    $galle = new LocationCoordinate(6.0329, 80.2168);

    $direct = $service->estimateRoute($colombo, $galle);
    $leg1 = $service->estimateRoute($colombo, $kandy);
    $leg2 = $service->estimateRoute($kandy, $galle);
    $viaKandy = $service->estimateRoute($colombo, $galle, [$kandy]);

    expect($viaKandy)->not->toBeNull()
        ->and($viaKandy->distanceKm)->toBeGreaterThan($direct->distanceKm)
        ->and($viaKandy->distanceKm)->toEqualWithDelta($leg1->distanceKm + $leg2->distanceKm, 0.2)
        ->and($viaKandy->metadata)->toBe(['provider' => 'haversine_approximation'])
        ->and($viaKandy->encodedPolyline)->toBeNull();
});
