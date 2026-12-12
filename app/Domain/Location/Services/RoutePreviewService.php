<?php

declare(strict_types=1);

namespace App\Domain\Location\Services;

use App\Domain\Location\Contracts\PlaceSearchContract;
use App\Domain\Location\Contracts\RouteEstimateContract;
use App\Domain\Location\DTOs\LocationCoordinate;
use App\Domain\Location\DTOs\PlaceSearchResult;
use App\Domain\Location\DTOs\RouteEstimateResult;
use App\Domain\Location\DTOs\RoutePreviewResult;
use Throwable;

class RoutePreviewService
{
    public function __construct(
        protected PlaceSearchContract $placeSearch,
        protected RouteEstimateContract $routeEstimate,
    ) {}

    /**
     * @param  array<int, array{
     *   label: string,
     *   place_id?: ?string,
     *   latitude?: ?float,
     *   longitude?: ?float
     * }>  $points
     */
    public function resolve(array $points, bool $returnToOrigin = false, bool $estimateDrivingRoute = true): RoutePreviewResult
    {
        $orderedInput = array_values($points);
        $fingerprint = $this->fingerprint($orderedInput, $returnToOrigin);

        if (count($orderedInput) < 2) {
            return new RoutePreviewResult(
                state: 'unavailable',
                points: [],
                outbound: null,
                return: null,
                unresolvedIndexes: [],
                fingerprint: $fingerprint,
            );
        }

        $resolvedPoints = [];
        $coordinates = [];
        $unresolvedIndexes = [];

        foreach ($orderedInput as $index => $rawPoint) {
            $resolved = $this->resolvePoint($rawPoint);
            $resolvedPoints[] = $resolved['point'];

            if ($resolved['coordinate'] instanceof LocationCoordinate) {
                $coordinates[] = $resolved['coordinate'];
            } else {
                $unresolvedIndexes[] = $index;
            }
        }

        if ($unresolvedIndexes !== []) {
            return new RoutePreviewResult(
                state: 'partial',
                points: $resolvedPoints,
                outbound: null,
                return: null,
                unresolvedIndexes: $unresolvedIndexes,
                fingerprint: $fingerprint,
            );
        }

        if (! $estimateDrivingRoute) {
            return new RoutePreviewResult(
                state: 'approximate',
                points: $resolvedPoints,
                outbound: null,
                return: null,
                unresolvedIndexes: [],
                fingerprint: $fingerprint,
            );
        }

        $origin = $coordinates[0];
        $destination = $coordinates[count($coordinates) - 1];
        $waypoints = array_slice($coordinates, 1, -1);

        try {
            $outbound = $this->routeEstimate->estimateRoute($origin, $destination, $waypoints);
        } catch (Throwable) {
            $outbound = null;
        }

        if (! $outbound instanceof RouteEstimateResult) {
            return new RoutePreviewResult(
                state: 'unavailable',
                points: $resolvedPoints,
                outbound: null,
                return: null,
                unresolvedIndexes: [],
                fingerprint: $fingerprint,
            );
        }

        $return = null;
        if ($returnToOrigin) {
            try {
                $return = $this->routeEstimate->estimateRoute(
                    $destination,
                    $origin,
                    array_reverse($waypoints),
                );
            } catch (Throwable) {
                $return = null;
            }

            if (! $return instanceof RouteEstimateResult) {
                return new RoutePreviewResult(
                    state: 'unavailable',
                    points: $resolvedPoints,
                    outbound: null,
                    return: null,
                    unresolvedIndexes: [],
                    fingerprint: $fingerprint,
                );
            }
        }

        $isApproximate = $outbound->encodedPolyline === null
            || ($returnToOrigin && $return !== null && $return->encodedPolyline === null);

        return new RoutePreviewResult(
            state: $isApproximate ? 'approximate' : 'ready',
            points: $resolvedPoints,
            outbound: $outbound,
            return: $return,
            unresolvedIndexes: [],
            fingerprint: $fingerprint,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $points
     */
    public function fingerprint(array $points, bool $returnToOrigin = false): string
    {
        return RoutePreviewResult::computeFingerprint($points, $returnToOrigin);
    }

    /**
     * Resolution priority:
     * 1. Explicit coordinate pair (pin)
     * 2. Valid place ID lookup
     * 3. Unique exact normalized known-label match (never guesses ambiguous search results)
     *
     * @param  array{
     *   label: string,
     *   place_id?: ?string,
     *   latitude?: ?float,
     *   longitude?: ?float
     * }  $rawPoint
     * @return array{
     *   point: array{label: string, place_id: ?string, latitude: ?float, longitude: ?float, resolved: bool},
     *   coordinate: ?LocationCoordinate
     * }
     */
    private function resolvePoint(array $rawPoint): array
    {
        $label = trim((string) ($rawPoint['label'] ?? ''));
        $placeId = isset($rawPoint['place_id']) && is_string($rawPoint['place_id']) && trim($rawPoint['place_id']) !== ''
            ? trim($rawPoint['place_id'])
            : null;
        $rawLat = $rawPoint['latitude'] ?? null;
        $rawLng = $rawPoint['longitude'] ?? null;

        // 1. Explicit pin
        if (is_numeric($rawLat) && is_numeric($rawLng)) {
            $lat = round((float) $rawLat, 6);
            $lng = round((float) $rawLng, 6);

            return [
                'point' => [
                    'label' => $label,
                    'place_id' => $placeId,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'resolved' => true,
                ],
                'coordinate' => new LocationCoordinate($lat, $lng),
            ];
        }

        // 2. Place ID details
        if ($placeId !== null) {
            try {
                $details = $this->placeSearch->getDetails($placeId);
                if ($details instanceof PlaceSearchResult && $details->coordinate instanceof LocationCoordinate) {
                    $lat = round($details->coordinate->latitude, 6);
                    $lng = round($details->coordinate->longitude, 6);

                    return [
                        'point' => [
                            'label' => $label,
                            'place_id' => $placeId,
                            'latitude' => $lat,
                            'longitude' => $lng,
                            'resolved' => true,
                        ],
                        'coordinate' => new LocationCoordinate($lat, $lng),
                    ];
                }
            } catch (Throwable) {
                // Fall through cleanly rather than crashing route resolution
            }
        }

        // 3. Unique exact normalized known-label match
        if ($label !== '') {
            $normalizedInput = RoutePreviewResult::normalizeLabel($label);

            try {
                $candidates = $this->placeSearch->search($label);
                $exactMatches = array_values(array_filter(
                    $candidates,
                    static function (PlaceSearchResult $candidate) use ($normalizedInput): bool {
                        if (! $candidate->coordinate instanceof LocationCoordinate) {
                            return false;
                        }

                        $mainMatch = $candidate->mainText !== null
                            && RoutePreviewResult::normalizeLabel($candidate->mainText) === $normalizedInput;
                        $addressMatch = RoutePreviewResult::normalizeLabel($candidate->formattedAddress) === $normalizedInput;

                        return $mainMatch || $addressMatch;
                    },
                ));

                if (count($exactMatches) === 1) {
                    $matched = $exactMatches[0];
                    $lat = round($matched->coordinate->latitude, 6);
                    $lng = round($matched->coordinate->longitude, 6);

                    return [
                        'point' => [
                            'label' => $label,
                            'place_id' => $placeId ?? $matched->placeId,
                            'latitude' => $lat,
                            'longitude' => $lng,
                            'resolved' => true,
                        ],
                        'coordinate' => new LocationCoordinate($lat, $lng),
                    ];
                }
            } catch (Throwable) {
                // Unresolved
            }
        }

        return [
            'point' => [
                'label' => $label,
                'place_id' => $placeId,
                'latitude' => null,
                'longitude' => null,
                'resolved' => false,
            ],
            'coordinate' => null,
        ];
    }
}
