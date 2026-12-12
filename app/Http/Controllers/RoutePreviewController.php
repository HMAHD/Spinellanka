<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Booking\ServiceType;
use App\Domain\Location\Services\RoutePreviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoutePreviewController extends Controller
{
    public function __invoke(Request $request, RoutePreviewService $routePreview): JsonResponse
    {
        $allowedTopKeys = ['_token', 'service_type', 'points', 'return_to_origin'];
        if (array_diff(array_keys($request->all()), $allowedTopKeys) !== []) {
            throw ValidationException::withMessages([
                'points' => 'Unexpected request fields supplied.',
            ]);
        }

        $rawPoints = $request->input('points');
        if (is_array($rawPoints)) {
            $allowedPointKeys = ['label', 'place_id', 'latitude', 'longitude'];
            foreach ($rawPoints as $idx => $point) {
                if (is_array($point) && array_diff(array_keys($point), $allowedPointKeys) !== []) {
                    throw ValidationException::withMessages([
                        "points.{$idx}" => 'Unexpected point fields supplied.',
                    ]);
                }
            }
        }

        $validated = $request->validate([
            'service_type' => ['required', 'string', Rule::in(array_map(static fn (ServiceType $s): string => $s->value, ServiceType::cases()))],
            'return_to_origin' => ['nullable', 'boolean'],
            'points' => ['required', 'array', 'min:2', 'max:12'],
            'points.*.label' => ['required', 'string', 'max:500'],
            'points.*.place_id' => ['nullable', 'string', 'max:255'],
            'points.*.latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:points.*.longitude'],
            'points.*.longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:points.*.latitude'],
        ]);

        $serviceType = ServiceType::from($validated['service_type']);
        $returnToOrigin = $request->boolean('return_to_origin');

        if ($returnToOrigin && $serviceType !== ServiceType::Ride) {
            throw ValidationException::withMessages([
                'return_to_origin' => 'Return leg routing is available only for Ride requests.',
            ]);
        }

        $points = array_map(
            static fn (array $pt): array => [
                'label' => trim((string) $pt['label']),
                'place_id' => isset($pt['place_id']) && trim((string) $pt['place_id']) !== '' ? trim((string) $pt['place_id']) : null,
                'latitude' => isset($pt['latitude']) ? (float) $pt['latitude'] : null,
                'longitude' => isset($pt['longitude']) ? (float) $pt['longitude'] : null,
            ],
            array_values($validated['points']),
        );

        $preview = $routePreview->resolve(
            points: $points,
            returnToOrigin: $returnToOrigin,
            estimateDrivingRoute: $serviceType !== ServiceType::Rent,
        );

        if ($serviceType === ServiceType::Ride) {
            $request->session()->put('ride_route_preview', $preview->toSessionArray());
        }

        return response()->json($preview->toResponseArray());
    }
}
