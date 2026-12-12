<?php

declare(strict_types=1);

namespace App\Domain\Location\DTOs;

final class RoutePreviewResult
{
    /**
     * @param  array<int, array{
     *   label: string,
     *   place_id: ?string,
     *   latitude: ?float,
     *   longitude: ?float,
     *   resolved: bool
     * }>  $points
     * @param  array<int, int>  $unresolvedIndexes
     */
    public function __construct(
        public readonly string $state,
        public readonly array $points,
        public readonly ?RouteEstimateResult $outbound,
        public readonly ?RouteEstimateResult $return,
        public readonly array $unresolvedIndexes,
        public readonly string $fingerprint,
    ) {}

    public static function normalizeLabel(string $label): string
    {
        return mb_strtolower((string) preg_replace('/\s+/', ' ', trim($label)));
    }

    /**
     * @param  array<int, array<string, mixed>>  $points
     */
    public static function computeFingerprint(array $points, bool $returnToOrigin = false): string
    {
        $normalized = [];

        foreach ($points as $point) {
            $label = trim((string) ($point['label'] ?? ''));
            $placeId = isset($point['place_id']) && is_string($point['place_id']) && trim($point['place_id']) !== ''
                ? trim($point['place_id'])
                : null;
            $lat = isset($point['latitude']) && is_numeric($point['latitude'])
                ? round((float) $point['latitude'], 6)
                : null;
            $lng = isset($point['longitude']) && is_numeric($point['longitude'])
                ? round((float) $point['longitude'], 6)
                : null;

            $normalized[] = [
                'label' => $label,
                'place_id' => $placeId,
                'latitude' => $lat,
                'longitude' => $lng,
            ];
        }

        return hash('sha256', json_encode([
            'points' => $normalized,
            'return_to_origin' => $returnToOrigin,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, mixed>
     */
    public function toResponseArray(): array
    {
        return [
            'state' => $this->state,
            'fingerprint' => $this->fingerprint,
            'points' => $this->points,
            'unresolved_indexes' => $this->unresolvedIndexes,
            'outbound' => $this->formatLeg($this->outbound),
            'return' => $this->formatLeg($this->return),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function toPersistenceArray(): ?array
    {
        if ($this->outbound === null) {
            return null;
        }

        return [
            'version' => 1,
            'state' => $this->state,
            'fingerprint' => $this->fingerprint,
            'provider' => (string) ($this->outbound->metadata['provider'] ?? 'unknown'),
            'approximate' => $this->outbound->encodedPolyline === null
                || ($this->return !== null && $this->return->encodedPolyline === null),
            'outbound' => $this->formatLeg($this->outbound),
            'return' => $this->formatLeg($this->return),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toSessionArray(): array
    {
        return [
            'state' => $this->state,
            'points' => $this->points,
            'unresolved_indexes' => $this->unresolvedIndexes,
            'fingerprint' => $this->fingerprint,
            'outbound' => $this->outbound === null ? null : [
                'distance_km' => $this->outbound->distanceKm,
                'duration_minutes' => $this->outbound->durationMinutes,
                'metadata' => $this->outbound->metadata,
                'encoded_polyline' => $this->outbound->encodedPolyline,
            ],
            'return' => $this->return === null ? null : [
                'distance_km' => $this->return->distanceKm,
                'duration_minutes' => $this->return->durationMinutes,
                'metadata' => $this->return->metadata,
                'encoded_polyline' => $this->return->encodedPolyline,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromSessionArray(array $data): ?self
    {
        if (! isset($data['state'], $data['points'], $data['fingerprint']) || ! is_array($data['points'])) {
            return null;
        }

        $outboundData = is_array($data['outbound'] ?? null) ? $data['outbound'] : null;
        $returnData = is_array($data['return'] ?? null) ? $data['return'] : null;

        $outbound = $outboundData !== null && isset($outboundData['distance_km'], $outboundData['duration_minutes'])
            ? new RouteEstimateResult(
                distanceKm: (float) $outboundData['distance_km'],
                durationMinutes: (float) $outboundData['duration_minutes'],
                metadata: is_array($outboundData['metadata'] ?? null) ? $outboundData['metadata'] : [],
                encodedPolyline: is_string($outboundData['encoded_polyline'] ?? null) ? $outboundData['encoded_polyline'] : null,
            )
            : null;

        $return = $returnData !== null && isset($returnData['distance_km'], $returnData['duration_minutes'])
            ? new RouteEstimateResult(
                distanceKm: (float) $returnData['distance_km'],
                durationMinutes: (float) $returnData['duration_minutes'],
                metadata: is_array($returnData['metadata'] ?? null) ? $returnData['metadata'] : [],
                encodedPolyline: is_string($returnData['encoded_polyline'] ?? null) ? $returnData['encoded_polyline'] : null,
            )
            : null;

        return new self(
            state: (string) $data['state'],
            points: $data['points'],
            outbound: $outbound,
            return: $return,
            unresolvedIndexes: is_array($data['unresolved_indexes'] ?? null) ? array_values(array_map('intval', $data['unresolved_indexes'])) : [],
            fingerprint: (string) $data['fingerprint'],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formatLeg(?RouteEstimateResult $leg): ?array
    {
        if ($leg === null) {
            return null;
        }

        return [
            'distance_km' => $leg->distanceKm,
            'duration_minutes' => (int) round($leg->durationMinutes),
            'encoded_polyline' => $leg->encodedPolyline,
            'provider' => (string) ($leg->metadata['provider'] ?? 'unknown'),
            'approximate' => $leg->encodedPolyline === null,
        ];
    }
}
