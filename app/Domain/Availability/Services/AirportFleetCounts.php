<?php

declare(strict_types=1);

namespace App\Domain\Availability\Services;

use App\Domain\Availability\Enums\ScheduleBlockKind;
use App\Domain\Availability\Enums\ScheduleBlockStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Catalog\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Schema;

final class AirportFleetCounts
{
    /** @return array<string, array{total: int, booked: int}> */
    public function today(): array
    {
        if (! Schema::hasTable('vehicles') || ! Schema::hasTable('vehicle_schedule_blocks')) {
            return [];
        }
        $start = now('Asia/Colombo')->startOfDay();
        $vehicles = Vehicle::query()->excludeSyntheticInProduction()
            ->where('status', VehicleStatus::Active)
            ->select(['id', 'eligible_for_pickup', 'eligible_for_transfer'])
            ->withExists(['scheduleBlocks as booked' => fn ($query) => $query
                ->where('kind', ScheduleBlockKind::ConfirmedBooking)
                ->where('status', ScheduleBlockStatus::Active)
                ->where('starts_at', '<', $start->copy()->addDay())
                ->where('ends_at', '>', $start)])
            ->get();

        $counts = [];
        foreach ([ServiceType::AirportPickup, ServiceType::AirportTransfer] as $service) {
            $eligible = $vehicles->where($service === ServiceType::AirportPickup ? 'eligible_for_pickup' : 'eligible_for_transfer', true);
            $counts[$service->value] = ['total' => $eligible->count(), 'booked' => $eligible->where('booked', true)->count()];
        }

        return $counts;
    }
}
