<?php

declare(strict_types=1);

namespace App\Domain\Location\Services;

use App\Domain\Location\Contracts\RouteEstimateContract;
use App\Domain\Location\DTOs\LocationCoordinate;
use App\Domain\Location\DTOs\RouteEstimateResult;
use App\Domain\Settings\Services\RuntimeProviderConfig;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleMapsRouteEstimateService implements RouteEstimateContract
{
    public function __construct(
        protected ?string $apiKey = null,
        protected int $timeoutSeconds = 5,
    ) {
        $runtime = app(RuntimeProviderConfig::class);
        $this->apiKey = $apiKey ?? $runtime->mapsKey();
        $this->timeoutSeconds = max(1, min(10, $runtime->mapsTimeoutSeconds()));
    }

    /**
     * Compute route distance, duration, and optional encoded polyline using Google Routes API v2.
     * Returns null on missing configuration or API error so callers degrade cleanly.
     *
     * @param  array<int, LocationCoordinate>  $waypoints
     */
    public function estimateRoute(
        LocationCoordinate $origin,
        LocationCoordinate $destination,
        array $waypoints = [],
    ): ?RouteEstimateResult {
        if (empty($this->apiKey)) {
            return null;
        }

        $orderedWaypoints = array_values($waypoints);
        $orderedSequence = [$origin, ...$orderedWaypoints, $destination];
        $cacheKey = 'maps_route_'.sha1(implode('|', array_map(
            static fn (LocationCoordinate $point): string => sprintf('%.6f,%.6f', $point->latitude, $point->longitude),
            $orderedSequence,
        )));

        $cached = Cache::get($cacheKey);
        if ($cached instanceof RouteEstimateResult) {
            return $cached;
        }

        try {
            $headers = [
                'X-Goog-Api-Key' => (string) $this->apiKey,
                'X-Goog-FieldMask' => 'routes.distanceMeters,routes.duration,routes.polyline.encodedPolyline',
            ];
            $allowedOrigin = app(RuntimeProviderConfig::class)->mapsAllowedOrigin();
            if (is_string($allowedOrigin) && $allowedOrigin !== '') {
                $headers['Referer'] = $allowedOrigin;
            }

            $payload = [
                'origin' => [
                    'location' => [
                        'latLng' => [
                            'latitude' => $origin->latitude,
                            'longitude' => $origin->longitude,
                        ],
                    ],
                ],
                'destination' => [
                    'location' => [
                        'latLng' => [
                            'latitude' => $destination->latitude,
                            'longitude' => $destination->longitude,
                        ],
                    ],
                ],
                'travelMode' => 'DRIVE',
                'routingPreference' => 'TRAFFIC_UNAWARE',
                'units' => 'METRIC',
            ];

            if ($orderedWaypoints !== []) {
                $payload['intermediates'] = array_map(
                    static fn (LocationCoordinate $waypoint): array => [
                        'location' => [
                            'latLng' => [
                                'latitude' => $waypoint->latitude,
                                'longitude' => $waypoint->longitude,
                            ],
                        ],
                    ],
                    $orderedWaypoints,
                );
            }

            $response = Http::withHeaders($headers)
                ->connectTimeout(3)
                ->timeout($this->timeoutSeconds)
                ->post('https://routes.googleapis.com/directions/v2:computeRoutes', $payload);

            if (! $response->successful()) {
                Log::warning('Google Routes computeRoutes returned non-2xx status; degrading to null.', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            $route = $response->json('routes.0');
            if (! is_array($route) || ! isset($route['distanceMeters'], $route['duration'])) {
                return null;
            }

            $distanceKm = round(((float) $route['distanceMeters']) / 1000.0, 1);
            $durationSeconds = (float) rtrim((string) $route['duration'], 's');
            $durationMinutes = max(1.0, round($durationSeconds / 60.0, 1));
            $rawPolyline = $route['polyline']['encodedPolyline'] ?? null;
            $encodedPolyline = is_string($rawPolyline) && $rawPolyline !== '' ? $rawPolyline : null;

            $result = new RouteEstimateResult(
                distanceKm: $distanceKm,
                durationMinutes: $durationMinutes,
                metadata: ['provider' => 'google_routes_v2'],
                encodedPolyline: $encodedPolyline,
            );

            Cache::put($cacheKey, $result, 900);

            return $result;
        } catch (Throwable $e) {
            Log::warning('Google Routes computeRoutes failed; degrading to null.', [
                'exception' => $this->redactSecrets($e->getMessage()),
            ]);

            return null;
        }
    }

    protected function redactSecrets(string $message): string
    {
        if (! empty($this->apiKey)) {
            $message = str_replace((string) $this->apiKey, '[REDACTED_MAPS_KEY]', $message);
        }

        return mb_substr($message, 0, 300);
    }
}
