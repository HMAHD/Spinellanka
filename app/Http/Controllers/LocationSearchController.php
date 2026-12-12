<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Location\Contracts\PlaceSearchContract;
use App\Domain\Location\DTOs\PlaceSearchResult;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class LocationSearchController extends Controller
{
    public function __invoke(Request $request, PlaceSearchContract $placeSearch): JsonResponse
    {
        $unexpected = array_diff(array_keys($request->all()), ['_token', 'query']);
        if ($unexpected !== []) {
            throw ValidationException::withMessages([
                'query' => 'Unexpected request fields supplied.',
            ]);
        }

        $rawQuery = $request->input('query');
        $request->merge([
            'query' => is_string($rawQuery) ? trim($rawQuery) : $rawQuery,
        ]);

        $validated = $request->validate([
            'query' => ['required', 'string', 'min:3', 'max:200'],
        ]);

        try {
            $matches = $placeSearch->search($validated['query'], ['limit' => 6]);
        } catch (Throwable) {
            $matches = [];
        }

        $results = array_map(
            static fn (PlaceSearchResult $item): array => [
                'place_id' => $item->placeId,
                'formatted_address' => $item->formattedAddress,
                'main_text' => $item->mainText,
                'secondary_text' => $item->secondaryText,
                'latitude' => $item->coordinate !== null ? round($item->coordinate->latitude, 6) : null,
                'longitude' => $item->coordinate !== null ? round($item->coordinate->longitude, 6) : null,
            ],
            array_slice(array_values($matches), 0, 6),
        );

        return response()->json([
            'results' => $results,
        ]);
    }
}
