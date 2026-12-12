<?php

declare(strict_types=1);

namespace App\Domain\Booking\Services;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Availability\DTOs\ScheduleIntervalData;
use App\Domain\Availability\Enums\ScheduleBlockKind;
use App\Domain\Availability\Services\AvailabilityService;
use App\Domain\Booking\DTOs\AirportPickupCriteria;
use App\Domain\Booking\DTOs\AirportTransferCriteria;
use App\Domain\Booking\DTOs\RentCriteria;
use App\Domain\Booking\DTOs\RideCriteria;
use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\ConfirmationChannel;
use App\Domain\Booking\Enums\ContactType;
use App\Domain\Booking\ServiceType;
use App\Domain\Identity\Permission;
use App\Domain\Messaging\Services\OutboxService;
use App\Domain\Pricing\Services\EstimateService;
use App\Models\AirportPickupDetail;
use App\Models\AirportTransferDetail;
use App\Models\Booking;
use App\Models\BookingContact;
use App\Models\GuestAccessToken;
use App\Models\RentDetail;
use App\Models\RentPolicy;
use App\Models\RideDetail;
use App\Models\RideStop;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ManualBookingService
{
    public function __construct(
        protected AvailabilityService $availabilityService,
        protected EstimateService $estimateService,
        protected AuditService $auditService,
        protected OutboxService $outboxService,
    ) {}

    /**
     * @param  array{
     *     source: BookingSource,
     *     criteria: AirportPickupCriteria,
     *     vehicle_id: int,
     *     estimate_reference: ?string,
     *     booker_first_name: string,
     *     booker_last_name: string,
     *     booker_phone: string,
     *     booker_is_whatsapp?: bool,
     *     booker_email?: ?string,
     *     confirmation_channel: ConfirmationChannel,
     *     confirmation_notes: string,
     *     override_reason?: ?string,
     * }  $data
     */
    public function createManualAirportPickup(array $data, User $staff): Booking
    {
        if (! $staff->can(Permission::BookingConfirm->value) && ! $staff->hasPermissionTo(Permission::BookingConfirm->value)) {
            throw new InvalidArgumentException('Staff member does not have booking.confirm permission.');
        }

        return DB::transaction(function () use ($data, $staff) {
            $vehicle = Vehicle::where('id', $data['vehicle_id'])->lockForUpdate()->firstOrFail();

            /** @var AirportPickupCriteria $criteria */
            $criteria = $data['criteria'];

            $tripDurationMinutes = $criteria->durationHours !== null
                ? (int) round($criteria->durationHours * 60)
                : (int) config('booking.airport_pickup.default_trip_duration_minutes', 180);

            $startsAt = (clone $criteria->arrivalTime)->setTimezone('Asia/Colombo');
            $endsAt = (clone $startsAt)->addMinutes($tripDurationMinutes);

            // Create schedule block directly as ConfirmedBooking
            $block = $this->availabilityService->createBlock(
                vehicle: $vehicle,
                kind: ScheduleBlockKind::ConfirmedBooking,
                start: $startsAt,
                end: $endsAt,
                bufferBefore: 0,
                bufferAfter: $vehicle->turnaround_buffer_minutes,
                options: [
                    'service_type' => ServiceType::AirportPickup,
                    'is_override' => ! empty($data['override_reason']),
                    'override_reason' => $data['override_reason'] ?? null,
                    'notes' => "Manual booking created by {$staff->name}",
                ],
                actor: $staff,
            );

            $estimate = null;
            if (! empty($data['estimate_reference'])) {
                $estimate = $this->estimateService->findByReference($data['estimate_reference']);
            }

            $payloadData = [
                'airport' => $criteria->airport,
                'flight_number' => $criteria->flightNumber,
                'arrival_time' => $criteria->arrivalTime->toIso8601String(),
                'destination_text' => $criteria->destinationText,
                'passenger_count' => $criteria->passengerCount,
                'luggage_count' => $criteria->luggageCount,
                'vehicle_id' => $vehicle->id,
                'total_amount_minor_units' => $estimate?->total_amount_minor_units,
            ];
            $requestHash = hash('sha256', serialize($payloadData));

            $now = Carbon::now('Asia/Colombo');
            $booking = Booking::create([
                'reference' => Booking::generateReference(),
                'service_type' => ServiceType::AirportPickup,
                'status' => BookingStatus::Confirmed,
                'vehicle_id' => $vehicle->id,
                'estimate_id' => $estimate?->id,
                'schedule_block_id' => $block->id,
                'source' => $data['source'],
                'assigned_staff_id' => $staff->id,
                'currency' => $estimate ? $estimate->currency : 'USD',
                'total_amount_minor_units' => $estimate?->total_amount_minor_units,
                'approximate_lkr_amount_minor_units' => $estimate?->approximate_lkr_amount_minor_units,
                'request_hash' => $requestHash,
                'confirmation_channel' => $data['confirmation_channel'],
                'confirmation_notes' => trim($data['confirmation_notes']),
                'confirmed_at' => $now,
            ]);

            // Update schedule block morph source
            $block->update([
                'source_type' => Booking::class,
                'source_id' => $booking->id,
            ]);

            // Create Contact
            BookingContact::create([
                'booking_id' => $booking->id,
                'type' => ContactType::Booker,
                'first_name' => trim($data['booker_first_name']),
                'last_name' => trim($data['booker_last_name']),
                'phone' => trim($data['booker_phone']),
                'is_whatsapp' => $data['booker_is_whatsapp'] ?? true,
                'email' => isset($data['booker_email']) && $data['booker_email'] ? trim($data['booker_email']) : null,
                'marketing_consent' => false,
            ]);

            BookingContact::create([
                'booking_id' => $booking->id,
                'type' => ContactType::LeadTraveler,
                'first_name' => trim($data['booker_first_name']),
                'last_name' => trim($data['booker_last_name']),
                'phone' => trim($data['booker_phone']),
                'is_whatsapp' => $data['booker_is_whatsapp'] ?? true,
                'email' => isset($data['booker_email']) && $data['booker_email'] ? trim($data['booker_email']) : null,
                'marketing_consent' => false,
            ]);

            // Create Airport Pickup Details
            AirportPickupDetail::create([
                'booking_id' => $booking->id,
                'airport' => $criteria->airport,
                'flight_number' => $criteria->flightNumber,
                'arrival_time' => $criteria->arrivalTime,
                'destination_text' => $criteria->destinationText,
                'destination_place_id' => $criteria->placeId,
                'destination_lat' => $criteria->destinationLat,
                'destination_lng' => $criteria->destinationLng,
                'destination_notes' => $criteria->destinationNotes,
                'passenger_count' => $criteria->passengerCount,
                'luggage_count' => $criteria->luggageCount,
                'meet_and_greet' => $criteria->meetAndGreet,
                'name_board_text' => $criteria->nameBoardText,
                'waiting_instructions' => $criteria->waitingInstructions,
            ]);

            // Mint guest access token for reservation tracking
            $plainToken = GuestAccessToken::generateToken();
            GuestAccessToken::create([
                'booking_id' => $booking->id,
                'token_hash' => GuestAccessToken::hashToken($plainToken),
                'expires_at' => Carbon::now('Asia/Colombo')->addDays(30),
            ]);

            $this->auditService->record(
                action: 'booking.manual_created',
                actor: $staff,
                summary: "Manually booked {$booking->reference} ({$data['source']->label()}) by {$staff->name}",
                metadata: [
                    'booking_id' => $booking->id,
                    'reference' => $booking->reference,
                    'source' => $data['source']->value,
                    'staff_id' => $staff->id,
                    'channel' => $data['confirmation_channel']->value,
                ],
                auditable: $booking,
                actorType: 'staff'
            );

            $statusUrl = route('booking.status', [
                'reference' => $booking->reference,
                'token' => $plainToken,
            ]);

            $this->outboxService->record(
                eventType: 'booking.confirmed',
                aggregate: $booking,
                payload: [
                    'booking_id' => $booking->id,
                    'reference' => $booking->reference,
                    'service_type' => $booking->service_type->value,
                    'status_url' => $statusUrl,
                    'channel' => $data['confirmation_channel']->value,
                ],
                idempotencyKey: "evt_booking_{$booking->id}_manual_confirmed_v1"
            );

            return $booking;
        });
    }

    /**
     * @param  array{
     *     source: BookingSource,
     *     criteria: AirportTransferCriteria,
     *     vehicle_id: int,
     *     estimate_reference: string|null,
     *     booker_first_name: string,
     *     booker_last_name: string,
     *     booker_phone: string,
     *     booker_is_whatsapp?: bool,
     *     booker_email?: string|null,
     *     lead_traveler_first_name?: string|null,
     *     lead_traveler_last_name?: string|null,
     *     lead_traveler_phone?: string|null,
     *     lead_traveler_is_whatsapp?: bool,
     *     lead_traveler_email?: string|null,
     *     confirmation_channel: ConfirmationChannel,
     *     confirmation_notes: string,
     *     override_reason?: string|null
     * }  $data
     */
    public function createManualAirportTransfer(array $data, User $staff): Booking
    {
        if (! $staff->can(Permission::BookingConfirm->value) && ! $staff->hasPermissionTo(Permission::BookingConfirm->value)) {
            throw new InvalidArgumentException('Staff member does not have booking.confirm permission.');
        }

        return DB::transaction(function () use ($data, $staff) {
            $vehicle = Vehicle::where('id', $data['vehicle_id'])->lockForUpdate()->firstOrFail();

            /** @var AirportTransferCriteria $criteria */
            $criteria = $data['criteria'];

            $tripDurationMinutes = $criteria->durationHours !== null
                ? (int) round($criteria->durationHours * 60)
                : (int) config('booking.airport_transfer.default_trip_duration_minutes', 180);

            $startsAt = (clone $criteria->chosenPickupTime)->setTimezone('Asia/Colombo');
            $endsAt = (clone $startsAt)->addMinutes($tripDurationMinutes);

            // Create schedule block directly as ConfirmedBooking
            $block = $this->availabilityService->createBlock(
                vehicle: $vehicle,
                kind: ScheduleBlockKind::ConfirmedBooking,
                start: $startsAt,
                end: $endsAt,
                bufferBefore: 0,
                bufferAfter: $vehicle->turnaround_buffer_minutes,
                options: [
                    'service_type' => ServiceType::AirportTransfer,
                    'is_override' => ! empty($data['override_reason']),
                    'override_reason' => $data['override_reason'] ?? null,
                    'notes' => "Manual airport transfer booking created by {$staff->name}",
                ],
                actor: $staff,
            );

            $estimate = null;
            if (! empty($data['estimate_reference'])) {
                $estimate = $this->estimateService->findByReference($data['estimate_reference']);
            }

            $payloadData = [
                'type' => 'airport_transfer',
                'airport' => $criteria->airport,
                'flight_number' => $criteria->flightNumber,
                'departure_time' => $criteria->departureTime->setTimezone('Asia/Colombo')->format('Y-m-d H:i:s'),
                'origin_text' => $criteria->originText,
                'chosen_pickup_time' => $criteria->chosenPickupTime->setTimezone('Asia/Colombo')->format('Y-m-d H:i:s'),
                'passenger_count' => $criteria->passengerCount,
                'luggage_count' => $criteria->luggageCount,
                'vehicle_id' => $vehicle->id,
                'total_amount_minor_units' => $estimate?->total_amount_minor_units,
            ];
            $requestHash = hash('sha256', serialize($payloadData));

            $now = Carbon::now('Asia/Colombo');
            $booking = Booking::create([
                'reference' => Booking::generateReference(),
                'service_type' => ServiceType::AirportTransfer,
                'status' => BookingStatus::Confirmed,
                'vehicle_id' => $vehicle->id,
                'estimate_id' => $estimate?->id,
                'schedule_block_id' => $block->id,
                'source' => $data['source'],
                'assigned_staff_id' => $staff->id,
                'currency' => $estimate ? $estimate->currency : 'USD',
                'total_amount_minor_units' => $estimate?->total_amount_minor_units,
                'approximate_lkr_amount_minor_units' => $estimate?->approximate_lkr_amount_minor_units,
                'request_hash' => $requestHash,
                'confirmation_channel' => $data['confirmation_channel'],
                'confirmation_notes' => trim($data['confirmation_notes']),
                'confirmed_at' => $now,
            ]);

            $block->update([
                'source_type' => Booking::class,
                'source_id' => $booking->id,
            ]);

            BookingContact::create([
                'booking_id' => $booking->id,
                'type' => ContactType::Booker,
                'first_name' => trim($data['booker_first_name']),
                'last_name' => trim($data['booker_last_name']),
                'phone' => trim($data['booker_phone']),
                'is_whatsapp' => $data['booker_is_whatsapp'] ?? true,
                'email' => isset($data['booker_email']) && $data['booker_email'] ? trim($data['booker_email']) : null,
                'marketing_consent' => false,
            ]);

            $hasLead = ! empty($data['lead_traveler_first_name']) || ! empty($data['lead_traveler_last_name']);
            BookingContact::create([
                'booking_id' => $booking->id,
                'type' => ContactType::LeadTraveler,
                'first_name' => $hasLead ? trim((string) ($data['lead_traveler_first_name'] ?? '')) : trim($data['booker_first_name']),
                'last_name' => $hasLead ? trim((string) ($data['lead_traveler_last_name'] ?? '')) : trim($data['booker_last_name']),
                'phone' => $hasLead && ! empty($data['lead_traveler_phone']) ? trim((string) $data['lead_traveler_phone']) : trim($data['booker_phone']),
                'is_whatsapp' => $hasLead && isset($data['lead_traveler_is_whatsapp']) ? (bool) $data['lead_traveler_is_whatsapp'] : ($data['booker_is_whatsapp'] ?? true),
                'email' => $hasLead
                    ? (isset($data['lead_traveler_email']) && $data['lead_traveler_email'] ? trim((string) $data['lead_traveler_email']) : null)
                    : (isset($data['booker_email']) && $data['booker_email'] ? trim((string) $data['booker_email']) : null),
                'marketing_consent' => false,
            ]);

            AirportTransferDetail::create([
                'booking_id' => $booking->id,
                'airport' => $criteria->airport,
                'flight_number' => $criteria->flightNumber,
                'departure_time' => $criteria->departureTime,
                'origin_text' => $criteria->originText,
                'origin_place_id' => $criteria->placeId,
                'origin_lat' => $criteria->originLat,
                'origin_lng' => $criteria->originLng,
                'origin_notes' => $criteria->originNotes,
                'recommended_pickup_time' => $criteria->recommendedPickupTime,
                'chosen_pickup_time' => $criteria->chosenPickupTime,
                'is_unsafe_time' => $criteria->isUnsafeTime,
                'warning_accepted' => $criteria->warningAccepted,
                'passenger_count' => $criteria->passengerCount,
                'luggage_count' => $criteria->luggageCount,
                'special_instructions' => $criteria->specialInstructions,
            ]);

            $plainToken = GuestAccessToken::generateToken();
            GuestAccessToken::create([
                'booking_id' => $booking->id,
                'token_hash' => GuestAccessToken::hashToken($plainToken),
                'expires_at' => Carbon::now('Asia/Colombo')->addDays(30),
            ]);

            $this->auditService->record(
                action: 'booking.manual_created',
                actor: $staff,
                summary: "Manually booked {$booking->reference} ({$data['source']->label()}) Airport Transfer by {$staff->name}",
                metadata: [
                    'booking_id' => $booking->id,
                    'reference' => $booking->reference,
                    'service_type' => ServiceType::AirportTransfer->value,
                    'source' => $data['source']->value,
                    'staff_id' => $staff->id,
                    'channel' => $data['confirmation_channel']->value,
                ],
                auditable: $booking,
                actorType: 'staff'
            );

            $statusUrl = route('booking.status', [
                'reference' => $booking->reference,
                'token' => $plainToken,
            ]);

            $this->outboxService->record(
                eventType: 'booking.confirmed',
                aggregate: $booking,
                payload: [
                    'booking_id' => $booking->id,
                    'reference' => $booking->reference,
                    'service_type' => ServiceType::AirportTransfer->value,
                    'status_url' => $statusUrl,
                    'channel' => $data['confirmation_channel']->value,
                ],
                idempotencyKey: "evt_booking_{$booking->id}_manual_confirmed_v1"
            );

            return $booking;
        });
    }

    /**
     * @param  array{
     *     source: BookingSource,
     *     criteria: RideCriteria,
     *     vehicle_id: int,
     *     estimate_reference: ?string,
     *     booker_first_name: string,
     *     booker_last_name: string,
     *     booker_phone: string,
     *     booker_is_whatsapp?: bool,
     *     booker_email?: string|null,
     *     lead_traveler_first_name?: string|null,
     *     lead_traveler_last_name?: string|null,
     *     lead_traveler_phone?: string|null,
     *     lead_traveler_is_whatsapp?: bool,
     *     lead_traveler_email?: string|null,
     *     confirmation_channel: ConfirmationChannel,
     *     confirmation_notes: string,
     *     override_reason?: string|null
     * }  $data
     */
    public function createManualRide(array $data, User $staff): Booking
    {
        if (! $staff->can(Permission::BookingConfirm->value) && ! $staff->hasPermissionTo(Permission::BookingConfirm->value)) {
            throw new InvalidArgumentException('Staff member does not have booking.confirm permission.');
        }

        return DB::transaction(function () use ($data, $staff) {
            $vehicle = Vehicle::where('id', $data['vehicle_id'])->lockForUpdate()->firstOrFail();

            /** @var RideCriteria $criteria */
            $criteria = $data['criteria'];

            $startsAt = (clone $criteria->pickupTime)->setTimezone('Asia/Colombo');
            $endsAt = (clone $startsAt)->addMinutes($criteria->effectiveOutboundDurationMinutes());

            $hasReturn = $criteria->hasReturn && $criteria->returnPickupTime !== null;
            $returnStartsAt = $hasReturn ? (clone $criteria->returnPickupTime)->setTimezone('Asia/Colombo') : null;
            $returnEndsAt = $returnStartsAt ? (clone $returnStartsAt)->addMinutes($criteria->effectiveReturnDurationMinutes()) : null;

            if ($hasReturn && $returnStartsAt && $returnEndsAt) {
                // Multi-interval confirmed blocks
                $outboundInterval = new ScheduleIntervalData(
                    startsAt: $startsAt,
                    endsAt: $endsAt,
                    bufferMinutesBefore: 0,
                    bufferMinutesAfter: $vehicle->turnaround_buffer_minutes,
                    notes: "Manual Ride Outbound: {$criteria->originText} to {$criteria->destinationText}"
                );
                $returnInterval = new ScheduleIntervalData(
                    startsAt: $returnStartsAt,
                    endsAt: $returnEndsAt,
                    bufferMinutesBefore: 0,
                    bufferMinutesAfter: $vehicle->turnaround_buffer_minutes,
                    notes: 'Manual Ride Return: '.($criteria->returnOriginText ?? $criteria->destinationText).' to '.($criteria->returnDestinationText ?? $criteria->originText)
                );

                $blocks = $this->availabilityService->createMultiIntervalBlocks(
                    vehicle: $vehicle,
                    kind: ScheduleBlockKind::ConfirmedBooking,
                    intervals: [$outboundInterval, $returnInterval],
                    options: [
                        'service_type' => ServiceType::Ride,
                        'override_reason' => $data['override_reason'] ?? null,
                        'is_override' => ! empty($data['override_reason']),
                        'notes' => "Manual ride booking created by {$staff->name}",
                    ],
                    actor: $staff,
                );

                $primaryBlock = $blocks->first();
            } else {
                $primaryBlock = $this->availabilityService->createBlock(
                    vehicle: $vehicle,
                    kind: ScheduleBlockKind::ConfirmedBooking,
                    start: $startsAt,
                    end: $endsAt,
                    bufferBefore: 0,
                    bufferAfter: $vehicle->turnaround_buffer_minutes,
                    options: [
                        'service_type' => ServiceType::Ride,
                        'override_reason' => $data['override_reason'] ?? null,
                        'notes' => "Manual ride booking created by {$staff->name}",
                    ],
                    actor: $staff,
                );
            }

            $estimate = null;
            if (! empty($data['estimate_reference'])) {
                $estimate = $this->estimateService->findByReference($data['estimate_reference']);
            }

            $stopsData = [];
            foreach ($criteria->stops as $stop) {
                $stopsData[] = [
                    'order' => $stop->stopOrder,
                    'location' => $stop->locationText,
                    'wait' => $stop->plannedWaitingMinutes,
                    'latitude' => $stop->latitude !== null ? round($stop->latitude, 6) : null,
                    'longitude' => $stop->longitude !== null ? round($stop->longitude, 6) : null,
                ];
            }
            $payloadData = Booking::buildRideRequestHashPayload(
                pickupTime: $criteria->pickupTime,
                originText: $criteria->originText,
                destinationText: $criteria->destinationText,
                hasReturn: $criteria->hasReturn,
                returnPickupTime: $criteria->returnPickupTime,
                passengerCount: $criteria->passengerCount,
                luggageCount: $criteria->luggageCount,
                stopsData: $stopsData,
                vehicleId: $vehicle->id,
                totalAmountMinorUnits: $estimate?->total_amount_minor_units,
                originLat: $criteria->originLat,
                originLng: $criteria->originLng,
                destinationLat: $criteria->destinationLat,
                destinationLng: $criteria->destinationLng,
                outboundDistanceKm: $criteria->outboundDistanceKm,
                outboundDurationMinutes: $criteria->outboundDurationMinutes,
                returnDistanceKm: $criteria->returnDistanceKm,
                returnDurationMinutes: $criteria->returnDurationMinutes,
                routeMapData: null,
            );
            $requestHash = hash('sha256', serialize($payloadData));

            $now = Carbon::now('Asia/Colombo');
            $booking = Booking::create([
                'reference' => Booking::generateReference(),
                'service_type' => ServiceType::Ride,
                'status' => BookingStatus::Confirmed,
                'vehicle_id' => $vehicle->id,
                'estimate_id' => $estimate?->id,
                'schedule_block_id' => $primaryBlock->id,
                'source' => $data['source'],
                'assigned_staff_id' => $staff->id,
                'currency' => $estimate ? $estimate->currency : 'USD',
                'total_amount_minor_units' => $estimate?->total_amount_minor_units,
                'approximate_lkr_amount_minor_units' => $estimate?->approximate_lkr_amount_minor_units,
                'request_hash' => $requestHash,
                'confirmation_channel' => $data['confirmation_channel'],
                'confirmation_notes' => trim($data['confirmation_notes']),
                'confirmed_at' => $now,
            ]);

            if (isset($blocks)) {
                foreach ($blocks as $b) {
                    $b->update([
                        'source_type' => Booking::class,
                        'source_id' => $booking->id,
                    ]);
                }
            } else {
                $primaryBlock->update([
                    'source_type' => Booking::class,
                    'source_id' => $booking->id,
                ]);
            }

            BookingContact::create([
                'booking_id' => $booking->id,
                'type' => ContactType::Booker,
                'first_name' => trim($data['booker_first_name']),
                'last_name' => trim($data['booker_last_name']),
                'phone' => trim($data['booker_phone']),
                'is_whatsapp' => $data['booker_is_whatsapp'] ?? true,
                'email' => isset($data['booker_email']) && $data['booker_email'] ? trim($data['booker_email']) : null,
                'marketing_consent' => false,
            ]);

            $hasLead = ! empty($data['lead_traveler_first_name']) || ! empty($data['lead_traveler_last_name']);
            BookingContact::create([
                'booking_id' => $booking->id,
                'type' => ContactType::LeadTraveler,
                'first_name' => $hasLead ? trim((string) ($data['lead_traveler_first_name'] ?? '')) : trim($data['booker_first_name']),
                'last_name' => $hasLead ? trim((string) ($data['lead_traveler_last_name'] ?? '')) : trim($data['booker_last_name']),
                'phone' => $hasLead && ! empty($data['lead_traveler_phone']) ? trim((string) $data['lead_traveler_phone']) : trim($data['booker_phone']),
                'is_whatsapp' => $hasLead && isset($data['lead_traveler_is_whatsapp']) ? (bool) $data['lead_traveler_is_whatsapp'] : ($data['booker_is_whatsapp'] ?? true),
                'email' => $hasLead
                    ? (isset($data['lead_traveler_email']) && $data['lead_traveler_email'] ? trim((string) $data['lead_traveler_email']) : null)
                    : (isset($data['booker_email']) && $data['booker_email'] ? trim((string) $data['booker_email']) : null),
                'marketing_consent' => false,
            ]);

            $detail = RideDetail::create([
                'booking_id' => $booking->id,
                'pickup_time' => $criteria->pickupTime,
                'origin_text' => $criteria->originText,
                'origin_latitude' => $criteria->originLat,
                'origin_longitude' => $criteria->originLng,
                'origin_notes' => $criteria->originNotes,
                'destination_text' => $criteria->destinationText,
                'destination_latitude' => $criteria->destinationLat,
                'destination_longitude' => $criteria->destinationLng,
                'destination_notes' => $criteria->destinationNotes,
                'has_return' => $criteria->hasReturn,
                'return_pickup_time' => $criteria->returnPickupTime,
                'return_origin_text' => $criteria->returnOriginText ?: ($criteria->hasReturn ? $criteria->destinationText : null),
                'return_destination_text' => $criteria->returnDestinationText ?: ($criteria->hasReturn ? $criteria->originText : null),
                'return_notes' => $criteria->returnNotes,
                'passenger_count' => $criteria->passengerCount,
                'luggage_count' => $criteria->luggageCount,
                'total_waiting_minutes' => $criteria->totalWaitingMinutes(),
                'estimated_outbound_distance_km' => $criteria->outboundDistanceKm,
                'estimated_outbound_duration_minutes' => $criteria->outboundDurationMinutes,
                'estimated_return_distance_km' => $criteria->returnDistanceKm,
                'estimated_return_duration_minutes' => $criteria->returnDurationMinutes,
                'route_map_data' => null,
            ]);

            foreach ($criteria->stops as $stop) {
                RideStop::create([
                    'ride_detail_id' => $detail->id,
                    'stop_order' => $stop->stopOrder,
                    'location_text' => $stop->locationText,
                    'latitude' => $stop->latitude,
                    'longitude' => $stop->longitude,
                    'planned_waiting_minutes' => $stop->plannedWaitingMinutes,
                    'notes' => $stop->notes,
                ]);
            }

            $plainToken = GuestAccessToken::generateToken();
            GuestAccessToken::create([
                'booking_id' => $booking->id,
                'token_hash' => GuestAccessToken::hashToken($plainToken),
                'expires_at' => Carbon::now('Asia/Colombo')->addDays(30),
            ]);

            $this->auditService->record(
                action: 'booking.manual_created',
                actor: $staff,
                summary: "Manually booked {$booking->reference} ({$data['source']->label()}) Ride by {$staff->name}",
                metadata: [
                    'booking_id' => $booking->id,
                    'reference' => $booking->reference,
                    'service_type' => ServiceType::Ride->value,
                    'source' => $data['source']->value,
                    'staff_id' => $staff->id,
                    'channel' => $data['confirmation_channel']->value,
                    'stops_count' => count($criteria->stops),
                    'has_return' => $criteria->hasReturn,
                ],
                auditable: $booking,
                actorType: 'staff'
            );

            $statusUrl = route('booking.status', [
                'reference' => $booking->reference,
                'token' => $plainToken,
            ]);

            $this->outboxService->record(
                eventType: 'booking.confirmed',
                aggregate: $booking,
                payload: [
                    'booking_id' => $booking->id,
                    'reference' => $booking->reference,
                    'service_type' => ServiceType::Ride->value,
                    'status_url' => $statusUrl,
                    'channel' => $data['confirmation_channel']->value,
                ],
                idempotencyKey: "evt_booking_{$booking->id}_manual_confirmed_v1"
            );

            return $booking;
        });
    }

    /**
     * @param  array{
     *     source: BookingSource,
     *     criteria: RentCriteria,
     *     vehicle_id: int,
     *     estimate_reference: ?string,
     *     booker_first_name: string,
     *     booker_last_name: string,
     *     booker_phone: string,
     *     booker_is_whatsapp?: bool,
     *     booker_email?: ?string,
     *     confirmation_channel: ConfirmationChannel,
     *     confirmation_notes: string,
     *     override_reason?: ?string,
     * }  $data
     */
    public function createManualRent(array $data, User $staff): Booking
    {
        if (! $staff->can(Permission::BookingConfirm->value) && ! $staff->hasPermissionTo(Permission::BookingConfirm->value)) {
            throw new InvalidArgumentException('Staff member does not have booking.confirm permission.');
        }

        return DB::transaction(function () use ($data, $staff) {
            $vehicle = Vehicle::where('id', $data['vehicle_id'])->lockForUpdate()->firstOrFail();

            /** @var RentCriteria $criteria */
            $criteria = $data['criteria'];

            $startsAt = (clone $criteria->pickupDateTime)->setTimezone('Asia/Colombo');
            $endsAt = (clone $criteria->returnDateTime)->setTimezone('Asia/Colombo');

            // Invariant 6: Rent creates no driver assignment.
            $block = $this->availabilityService->createBlock(
                vehicle: $vehicle,
                kind: ScheduleBlockKind::ConfirmedBooking,
                start: $startsAt,
                end: $endsAt,
                bufferBefore: 0,
                bufferAfter: $vehicle->turnaround_buffer_minutes,
                options: [
                    'service_type' => ServiceType::Rent,
                    'is_override' => ! empty($data['override_reason']),
                    'override_reason' => $data['override_reason'] ?? null,
                    'notes' => "Manual Rent booking created by {$staff->name}",
                ],
                actor: $staff,
            );

            $estimate = null;
            if (! empty($data['estimate_reference'])) {
                $estimate = $this->estimateService->findByReference($data['estimate_reference']);
            }

            $payloadData = [
                'type' => 'rent',
                'pickup_datetime' => $criteria->pickupDateTime->setTimezone('Asia/Colombo')->format('Y-m-d H:i:s'),
                'return_datetime' => $criteria->returnDateTime->setTimezone('Asia/Colombo')->format('Y-m-d H:i:s'),
                'duration_days' => $criteria->durationDays,
                'extra_hours' => $criteria->extraHours,
                'pickup_location_text' => $criteria->pickupLocationText,
                'return_location_text' => $criteria->returnLocationText,
                'driver_age' => $criteria->driverAge,
                'driver_licence_country' => $criteria->driverLicenceCountry,
                'driver_licence_years' => $criteria->driverLicenceYears,
                'vehicle_id' => $vehicle->id,
                'total_amount_minor_units' => $estimate?->total_amount_minor_units,
            ];
            $requestHash = hash('sha256', serialize($payloadData));

            $now = Carbon::now('Asia/Colombo');
            $booking = Booking::create([
                'reference' => Booking::generateReference(),
                'service_type' => ServiceType::Rent,
                'status' => BookingStatus::Confirmed,
                'vehicle_id' => $vehicle->id,
                'estimate_id' => $estimate?->id,
                'schedule_block_id' => $block->id,
                'source' => $data['source'],
                'assigned_staff_id' => $staff->id,
                'currency' => $estimate ? $estimate->currency : 'USD',
                'total_amount_minor_units' => $estimate?->total_amount_minor_units,
                'approximate_lkr_amount_minor_units' => $estimate?->approximate_lkr_amount_minor_units,
                'request_hash' => $requestHash,
                'confirmation_channel' => $data['confirmation_channel'],
                'confirmation_notes' => trim($data['confirmation_notes']),
                'confirmed_at' => $now,
            ]);

            $block->update([
                'source_type' => Booking::class,
                'source_id' => $booking->id,
            ]);

            BookingContact::create([
                'booking_id' => $booking->id,
                'type' => ContactType::Booker,
                'first_name' => trim($data['booker_first_name']),
                'last_name' => trim($data['booker_last_name']),
                'phone' => trim($data['booker_phone']),
                'is_whatsapp' => $data['booker_is_whatsapp'] ?? true,
                'email' => isset($data['booker_email']) && $data['booker_email'] ? trim($data['booker_email']) : null,
                'marketing_consent' => false,
            ]);

            BookingContact::create([
                'booking_id' => $booking->id,
                'type' => ContactType::LeadTraveler,
                'first_name' => trim($data['booker_first_name']),
                'last_name' => trim($data['booker_last_name']),
                'phone' => trim($data['booker_phone']),
                'is_whatsapp' => $data['booker_is_whatsapp'] ?? true,
                'email' => isset($data['booker_email']) && $data['booker_email'] ? trim($data['booker_email']) : null,
                'marketing_consent' => false,
            ]);

            $policy = RentPolicy::current();
            $includedDistanceKm = $criteria->durationDays * $policy->daily_mileage_km;
            $deliveryFee = $criteria->deliveryCount * $policy->hotel_delivery_fee_minor_units;

            RentDetail::create([
                'booking_id' => $booking->id,
                'rent_policy_id' => $policy->id,
                'pickup_datetime' => $criteria->pickupDateTime,
                'return_datetime' => $criteria->returnDateTime,
                'duration_days' => $criteria->durationDays,
                'extra_hours' => $criteria->extraHours,
                'pickup_location_type' => $criteria->pickupLocationType,
                'pickup_location_text' => $criteria->pickupLocationText,
                'pickup_place_id' => $criteria->pickupPlaceId,
                'pickup_lat' => $criteria->pickupLat,
                'pickup_lng' => $criteria->pickupLng,
                'return_location_type' => $criteria->returnLocationType,
                'return_location_text' => $criteria->returnLocationText,
                'return_place_id' => $criteria->returnPlaceId,
                'return_lat' => $criteria->returnLat,
                'return_lng' => $criteria->returnLng,
                'driver_age' => $criteria->driverAge,
                'driver_licence_country' => $criteria->driverLicenceCountry,
                'driver_licence_years' => $criteria->driverLicenceYears,
                'has_idp' => $criteria->hasIdp,
                'has_additional_driver' => $criteria->hasAdditionalDriver,
                'additional_driver_name' => $criteria->additionalDriverName,
                'additional_driver_age' => $criteria->additionalDriverAge,
                'additional_driver_licence_country' => $criteria->additionalDriverLicenceCountry,
                'additional_driver_licence_years' => $criteria->additionalDriverLicenceYears,
                'additional_driver_has_idp' => $criteria->additionalDriverHasIdp,
                'expected_distance_km' => $criteria->expectedDistanceKm,
                'included_distance_km' => $includedDistanceKm,
                'excess_mileage_rate_minor_units' => $policy->excess_mileage_rate_minor_units,
                'fuel_policy' => 'same_to_same',
                'delivery_fee_minor_units' => $deliveryFee,
                'security_deposit_minor_units' => $policy->security_deposit_minor_units,
                'insurance_excess_minor_units' => $policy->insurance_excess_minor_units,
                'original_documents_acknowledged' => true,
                'original_documents_inspected' => false,
                'special_instructions' => $criteria->specialInstructions,
            ]);

            $plainToken = GuestAccessToken::generateToken();
            GuestAccessToken::create([
                'booking_id' => $booking->id,
                'token_hash' => GuestAccessToken::hashToken($plainToken),
                'expires_at' => Carbon::now('Asia/Colombo')->addDays(30),
            ]);

            $this->auditService->record(
                action: 'booking.manual_created',
                actor: $staff,
                summary: "Manually booked {$booking->reference} ({$data['source']->label()}) Rent by {$staff->name}",
                metadata: [
                    'booking_id' => $booking->id,
                    'reference' => $booking->reference,
                    'service_type' => ServiceType::Rent->value,
                    'source' => $data['source']->value,
                    'staff_id' => $staff->id,
                    'channel' => $data['confirmation_channel']->value,
                ],
                auditable: $booking,
                actorType: 'staff'
            );

            $statusUrl = route('booking.status', [
                'reference' => $booking->reference,
                'token' => $plainToken,
            ]);

            $this->outboxService->record(
                eventType: 'booking.confirmed',
                aggregate: $booking,
                payload: [
                    'booking_id' => $booking->id,
                    'reference' => $booking->reference,
                    'service_type' => ServiceType::Rent->value,
                    'status_url' => $statusUrl,
                    'channel' => $data['confirmation_channel']->value,
                ],
                idempotencyKey: "evt_booking_{$booking->id}_manual_confirmed_v1"
            );

            return $booking;
        });
    }
}
