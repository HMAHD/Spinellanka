<?php

declare(strict_types=1);

namespace App\Domain\Operations\Services;

use App\Domain\Availability\Enums\ScheduleBlockKind;
use App\Domain\Availability\Enums\ScheduleBlockStatus;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\ProposalStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Messaging\Enums\MessageDeliveryStatus;
use App\Domain\Operations\DTOs\OperationalAlertDTO;
use App\Domain\Operations\Enums\OperationalAlertSeverity;
use App\Models\Booking;
use App\Models\MessageDelivery;
use App\Models\Proposal;
use App\Models\VehicleScheduleBlock;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class OperationsAlertService
{
    /**
     * Aggregate active operational alerts ranked by severity then urgency timestamp, capped at 50.
     *
     * @return array<int, OperationalAlertDTO>
     */
    public function getActiveAlerts(
        ?Carbon $windowStart = null,
        ?Carbon $windowEnd = null,
        int $limitPerCategory = 10,
    ): array {
        $start = $windowStart ?? Carbon::now('Asia/Colombo');
        $end = $windowEnd ?? $start->copy()->addHours(48);

        $alerts = array_merge(
            $this->getConflictAlerts($start, $end, $limitPerCategory),
            $this->getUnassignedTripAlerts($start, $end, $limitPerCategory),
            $this->getDeadlineAlerts($limitPerCategory),
            $this->getStaleRequestAlerts($limitPerCategory),
            $this->getDeliveryFailureAlerts($limitPerCategory),
        );

        usort($alerts, function (OperationalAlertDTO $a, OperationalAlertDTO $b): int {
            $severityOrder = [
                OperationalAlertSeverity::Critical->value => 1,
                OperationalAlertSeverity::Warning->value => 2,
                OperationalAlertSeverity::Info->value => 3,
            ];

            $severityComparison = ($severityOrder[$a->severity->value] ?? 99) <=> ($severityOrder[$b->severity->value] ?? 99);
            if ($severityComparison !== 0) {
                return $severityComparison;
            }

            $aTime = $a->sortAt?->getTimestamp() ?? PHP_INT_MAX;
            $bTime = $b->sortAt?->getTimestamp() ?? PHP_INT_MAX;

            if ($aTime !== $bTime) {
                return $aTime <=> $bTime;
            }

            return $a->id <=> $b->id;
        });

        return array_slice($alerts, 0, 50);
    }

    /**
     * Detect overlapping schedule conflicts on vehicles and drivers within a planning window.
     *
     * @return array<int, OperationalAlertDTO>
     */
    public function getConflictAlerts(
        ?Carbon $windowStart = null,
        ?Carbon $windowEnd = null,
        int $limit = 10,
    ): array {
        $start = $windowStart ?? Carbon::now('Asia/Colombo');
        $end = $windowEnd ?? $start->copy()->addHours(48);
        $tz = (string) config('app.timezone', 'Asia/Colombo');
        $startStr = $start->copy()->setTimezone($tz)->toDateTimeString();
        $endStr = $end->copy()->setTimezone($tz)->toDateTimeString();

        $alerts = [];

        $vehicleOverlaps = DB::table('vehicle_schedule_blocks as b1')
            ->join('vehicle_schedule_blocks as b2', function ($join): void {
                $join->on('b1.vehicle_id', '=', 'b2.vehicle_id')
                    ->whereColumn('b1.id', '<', 'b2.id')
                    ->whereRaw('b1.effective_start < b2.effective_end')
                    ->whereRaw('b1.effective_end > b2.effective_start')
                    ->whereRaw('(b1.group_id IS NULL OR b2.group_id IS NULL OR b1.group_id != b2.group_id)');
            })
            ->join('vehicles', 'b1.vehicle_id', '=', 'vehicles.id')
            ->where('b1.status', ScheduleBlockStatus::Active->value)
            ->where('b2.status', ScheduleBlockStatus::Active->value)
            ->where('b1.blocks_availability', true)
            ->where('b2.blocks_availability', true)
            ->where('b1.effective_start', '<=', $endStr)
            ->where('b1.effective_end', '>=', $startStr)
            ->where('b2.effective_start', '<=', $endStr)
            ->where('b2.effective_end', '>=', $startStr)
            ->orderBy('b1.effective_start')
            ->limit($limit)
            ->select(
                'b1.id as block_1_id',
                'b2.id as block_2_id',
                'b1.vehicle_id',
                'b1.effective_start as b1_start',
                'b2.effective_start as b2_start',
                'vehicles.make',
                'vehicles.model',
                'vehicles.license_plate'
            )
            ->get();

        foreach ($vehicleOverlaps as $overlap) {
            $b1Start = Carbon::parse($overlap->b1_start, $tz);
            $b2Start = Carbon::parse($overlap->b2_start, $tz);
            $overlapStart = $b1Start->gte($b2Start) ? $b1Start : $b2Start;

            $alerts[] = new OperationalAlertDTO(
                id: "conflict_veh_{$overlap->vehicle_id}_{$overlap->block_1_id}_{$overlap->block_2_id}",
                severity: OperationalAlertSeverity::Critical,
                title: "Schedule Conflict on {$overlap->make} {$overlap->model} ({$overlap->license_plate})",
                description: "Blocks #{$overlap->block_1_id} and #{$overlap->block_2_id} overlap and both block availability.",
                category: 'conflict',
                vehicle_id: (int) $overlap->vehicle_id,
                sortAt: $overlapStart,
            );
        }

        $driverOverlaps = DB::table('vehicle_schedule_blocks as b1')
            ->join('vehicle_schedule_blocks as b2', function ($join): void {
                $join->on('b1.driver_id', '=', 'b2.driver_id')
                    ->whereColumn('b1.id', '<', 'b2.id')
                    ->whereColumn('b1.vehicle_id', '!=', 'b2.vehicle_id')
                    ->whereRaw('b1.effective_start < b2.effective_end')
                    ->whereRaw('b1.effective_end > b2.effective_start');
            })
            ->join('drivers', 'b1.driver_id', '=', 'drivers.id')
            ->where('b1.status', ScheduleBlockStatus::Active->value)
            ->where('b2.status', ScheduleBlockStatus::Active->value)
            ->where('b1.blocks_availability', true)
            ->where('b2.blocks_availability', true)
            ->whereNotNull('b1.driver_id')
            ->where('b1.effective_start', '<=', $endStr)
            ->where('b1.effective_end', '>=', $startStr)
            ->where('b2.effective_start', '<=', $endStr)
            ->where('b2.effective_end', '>=', $startStr)
            ->orderBy('b1.effective_start')
            ->limit($limit)
            ->select(
                'b1.id as block_1_id',
                'b2.id as block_2_id',
                'b1.driver_id',
                'b1.effective_start as b1_start',
                'b2.effective_start as b2_start',
                'drivers.public_name as driver_name'
            )
            ->get();

        foreach ($driverOverlaps as $overlap) {
            $b1Start = Carbon::parse($overlap->b1_start, $tz);
            $b2Start = Carbon::parse($overlap->b2_start, $tz);
            $overlapStart = $b1Start->gte($b2Start) ? $b1Start : $b2Start;

            $alerts[] = new OperationalAlertDTO(
                id: "conflict_drv_{$overlap->driver_id}_{$overlap->block_1_id}_{$overlap->block_2_id}",
                severity: OperationalAlertSeverity::Critical,
                title: "Driver Assignment Conflict: {$overlap->driver_name}",
                description: "Driver is scheduled for overlapping blocks across different vehicles (#{$overlap->block_1_id} & #{$overlap->block_2_id}).",
                category: 'conflict',
                driver_id: (int) $overlap->driver_id,
                sortAt: $overlapStart,
            );
        }

        usort($alerts, fn (OperationalAlertDTO $a, OperationalAlertDTO $b): int => ($a->sortAt?->getTimestamp() ?? PHP_INT_MAX) <=> ($b->sortAt?->getTimestamp() ?? PHP_INT_MAX));

        return array_slice($alerts, 0, $limit);
    }

    /**
     * Detect confirmed chauffeured trips within the target window (default next 48h) lacking an assigned driver.
     *
     * @return array<int, OperationalAlertDTO>
     */
    public function getUnassignedTripAlerts(
        ?Carbon $windowStart = null,
        ?Carbon $windowEnd = null,
        int $limit = 10,
    ): array {
        $now = $windowStart ?? Carbon::now('Asia/Colombo');
        $horizon = $windowEnd ?? $now->copy()->addHours(48);
        $tz = (string) config('app.timezone', 'Asia/Colombo');
        $startStr = $now->copy()->setTimezone($tz)->toDateTimeString();
        $endStr = $horizon->copy()->setTimezone($tz)->toDateTimeString();

        $alerts = [];

        $unassignedBookings = Booking::query()
            ->with([
                'vehicle',
                'airportPickupDetail',
                'airportTransferDetail',
                'rideDetail',
                'rentDetail',
            ])
            ->where('status', BookingStatus::Confirmed)
            ->whereIn('service_type', [
                ServiceType::AirportPickup,
                ServiceType::AirportTransfer,
                ServiceType::Ride,
            ])
            ->whereNull('assigned_driver_id')
            ->where(function (Builder $query) use ($startStr, $endStr): void {
                $query
                    ->whereHas('airportPickupDetail', fn (Builder $q): Builder => $q->whereBetween('arrival_time', [$startStr, $endStr]))
                    ->orWhereHas('airportTransferDetail', fn (Builder $q): Builder => $q->whereBetween('chosen_pickup_time', [$startStr, $endStr]))
                    ->orWhereHas('rideDetail', fn (Builder $q): Builder => $q->whereBetween('pickup_time', [$startStr, $endStr]));
            })
            ->orderBy('id')
            ->limit($limit)
            ->get();

        foreach ($unassignedBookings as $booking) {
            $startTime = $booking->getServiceStartTime();
            if ($startTime && $startTime->gte($now) && $startTime->lte($horizon)) {
                $hoursUntil = (int) round(Carbon::now('Asia/Colombo')->diffInHours($startTime, false));
                $alerts[] = new OperationalAlertDTO(
                    id: "unassigned_{$booking->id}",
                    severity: OperationalAlertSeverity::Critical,
                    title: "Unassigned Chauffeured Trip: {$booking->reference}",
                    description: "Confirmed {$booking->service_type->label()} starts in ~{$hoursUntil}h ({$startTime->copy()->setTimezone('Asia/Colombo')->format('d M h:i A')}) with no driver assigned.",
                    category: 'unassigned_trip',
                    booking_id: $booking->id,
                    booking_reference: $booking->reference,
                    vehicle_id: $booking->vehicle_id,
                    sortAt: $startTime,
                );
            }
        }

        usort($alerts, fn (OperationalAlertDTO $a, OperationalAlertDTO $b): int => ($a->sortAt?->getTimestamp() ?? PHP_INT_MAX) <=> ($b->sortAt?->getTimestamp() ?? PHP_INT_MAX));

        return array_slice($alerts, 0, $limit);
    }

    /**
     * Detect imminent checkout holds (<5m) and proposal response deadlines (<2h).
     *
     * @return array<int, OperationalAlertDTO>
     */
    public function getDeadlineAlerts(int $limit = 10): array
    {
        $alerts = [];
        $now = Carbon::now('Asia/Colombo');

        $expiringHolds = VehicleScheduleBlock::query()
            ->with(['vehicle'])
            ->where('kind', ScheduleBlockKind::CheckoutHold)
            ->where('status', ScheduleBlockStatus::Active)
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', $now)
            ->where('expires_at', '<=', $now->copy()->addMinutes(5))
            ->orderBy('expires_at')
            ->limit($limit)
            ->get();

        foreach ($expiringHolds as $hold) {
            $minsLeft = max(1, (int) round($now->diffInMinutes($hold->expires_at)));
            $alerts[] = new OperationalAlertDTO(
                id: "hold_expiry_{$hold->id}",
                severity: OperationalAlertSeverity::Warning,
                title: "Checkout Hold Expiring: {$hold->vehicle->make} {$hold->vehicle->model}",
                description: "Checkout hold #{$hold->id} expires in {$minsLeft} minute(s).",
                category: 'deadline',
                vehicle_id: $hold->vehicle_id,
                sortAt: $hold->expires_at,
            );
        }

        $expiringProposals = Proposal::query()
            ->with(['booking'])
            ->where('status', ProposalStatus::Sent)
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', $now)
            ->where('expires_at', '<=', $now->copy()->addHours(2))
            ->orderBy('expires_at')
            ->limit($limit)
            ->get();

        foreach ($expiringProposals as $proposal) {
            $minsLeft = max(1, (int) round($now->diffInMinutes($proposal->expires_at)));
            $alerts[] = new OperationalAlertDTO(
                id: "prop_expiry_{$proposal->id}",
                severity: OperationalAlertSeverity::Warning,
                title: "Proposal Deadline Imminent: {$proposal->reference}",
                description: "Proposal version {$proposal->version} for booking {$proposal->booking->reference} expires in {$minsLeft} minute(s).",
                category: 'deadline',
                booking_id: $proposal->booking_id,
                booking_reference: $proposal->booking->reference,
                sortAt: $proposal->expires_at,
            );
        }

        usort($alerts, fn (OperationalAlertDTO $a, OperationalAlertDTO $b): int => ($a->sortAt?->getTimestamp() ?? PHP_INT_MAX) <=> ($b->sortAt?->getTimestamp() ?? PHP_INT_MAX));

        return array_slice($alerts, 0, $limit);
    }

    /**
     * Detect bookings submitted > 24 hours ago that remain unreviewed.
     *
     * @return array<int, OperationalAlertDTO>
     */
    public function getStaleRequestAlerts(int $limit = 10): array
    {
        $alerts = [];
        $now = Carbon::now('Asia/Colombo');
        $cutoff = $now->copy()->subHours(24);

        $staleBookings = Booking::query()
            ->where('status', BookingStatus::Submitted)
            ->where('created_at', '<=', $cutoff)
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        foreach ($staleBookings as $booking) {
            $hoursWaiting = (int) round($booking->created_at->diffInHours($now));
            $alerts[] = new OperationalAlertDTO(
                id: "stale_sub_{$booking->id}",
                severity: OperationalAlertSeverity::Warning,
                title: "Stale Booking Request: {$booking->reference}",
                description: "Customer request submitted {$hoursWaiting}h ago has not yet been reviewed by staff.",
                category: 'stale_request',
                booking_id: $booking->id,
                booking_reference: $booking->reference,
                sortAt: $booking->created_at,
            );
        }

        return $alerts;
    }

    /**
     * Detect failed outbox message deliveries with redacted recipient/provider-error text.
     *
     * @return array<int, OperationalAlertDTO>
     */
    public function getDeliveryFailureAlerts(int $limit = 10): array
    {
        $alerts = [];

        $failedDeliveries = MessageDelivery::query()
            ->with(['booking'])
            ->where('status', MessageDeliveryStatus::Failed)
            ->latest('id')
            ->limit($limit)
            ->get();

        foreach ($failedDeliveries as $delivery) {
            $reference = $delivery->booking?->reference;
            $safeChannel = $delivery->channel->label();
            $safeStatus = $delivery->status->label();
            $description = $reference
                ? "{$safeChannel} notification for {$reference} status: {$safeStatus} (attempt {$delivery->attempts}/{$delivery->max_attempts})."
                : "{$safeChannel} notification #{$delivery->id} status: {$safeStatus} (attempt {$delivery->attempts}/{$delivery->max_attempts}).";

            $alerts[] = new OperationalAlertDTO(
                id: "failed_msg_{$delivery->id}",
                severity: OperationalAlertSeverity::Warning,
                title: "Message Delivery Failed: {$safeChannel}",
                description: $description,
                category: 'delivery_failure',
                booking_id: $delivery->booking_id,
                booking_reference: $reference,
                sortAt: $delivery->updated_at ?? $delivery->created_at,
            );
        }

        return $alerts;
    }
}
