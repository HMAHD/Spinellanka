<?php

declare(strict_types=1);

namespace App\Domain\Location\Services;

use App\Domain\Location\Contracts\RouteEstimateContract;
use App\Domain\Location\DTOs\LocationCoordinate;
use App\Domain\Location\DTOs\RouteEstimateResult;

class NullRouteEstimateService implements RouteEstimateContract
{
    /**
     * Approximate sequential road distance/duration across origin, ordered waypoints, and destination.
     * Never invents road-following polyline geometry.
     *
     * @param  array<int, LocationCoordinate>  $waypoints
     */
    public function estimateRoute(
        LocationCoordinate $origin,
        LocationCoordinate $destination,
        array $waypoints = [],
    ): ?RouteEstimateResult {
        $ordered = [$origin, ...array_values($waypoints), $destination];
        $legCount = count($ordered) - 1;

        if ($legCount === 1) {
            return $this->estimateLeg($ordered[0], $ordered[1]);
        }

        $totalDistanceKm = 0.0;
        $totalDurationMinutes = 0.0;

        for ($i = 0; $i < $legCount; $i++) {
            $leg = $this->estimateLeg($ordered[$i], $ordered[$i + 1]);
            $totalDistanceKm += $leg->distanceKm;
            $totalDurationMinutes += $leg->durationMinutes;
        }

        return new RouteEstimateResult(
            distanceKm: round($totalDistanceKm, 1),
            durationMinutes: max(30.0, round($totalDurationMinutes)),
            metadata: ['provider' => 'haversine_approximation'],
            encodedPolyline: null,
        );
    }

    private function estimateLeg(LocationCoordinate $from, LocationCoordinate $to): RouteEstimateResult
    {
        $lat1 = deg2rad($from->latitude);
        $lng1 = deg2rad($from->longitude);
        $lat2 = deg2rad($to->latitude);
        $lng2 = deg2rad($to->longitude);

        $dLat = $lat2 - $lat1;
        $dLng = $lng2 - $lng1;

        $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $earthRadiusKm = 6371.0;
        $straightLineKm = $earthRadiusKm * $c;

        if ($straightLineKm < 0.1) {
            return new RouteEstimateResult(
                distanceKm: 5.0,
                durationMinutes: 15.0,
                metadata: ['provider' => 'haversine_approximation'],
                encodedPolyline: null,
            );
        }

        $roadDistanceKm = round($straightLineKm * 1.35, 1);
        $durationMinutes = round(($roadDistanceKm / 45.0) * 60.0);

        return new RouteEstimateResult(
            distanceKm: $roadDistanceKm,
            durationMinutes: max(30.0, $durationMinutes),
            metadata: ['provider' => 'haversine_approximation'],
            encodedPolyline: null,
        );
    }
}
