<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Availability\Enums\ScheduleBlockStatus;
use App\Domain\Identity\Permission;
use App\Filament\Resources\Catalog\Vehicles\VehicleResource;
use App\Models\Vehicle;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Throwable;

class FleetReadinessWidget extends Widget
{
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.fleet-readiness';

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::FleetView->value);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        try {
            $now = Carbon::now('Asia/Colombo');
            $tz = (string) config('app.timezone', 'Asia/Colombo');
            $nowStr = $now->copy()->setTimezone($tz)->toDateTimeString();

            $vehicles = Vehicle::query()
                ->with([
                    'driverAssignments' => fn (HasMany $q): HasMany => $q
                        ->with('driver')
                        ->where('is_permanent', true)
                        ->orderByDesc('id'),
                    'scheduleBlocks' => fn (HasMany $q): HasMany => $q
                        ->where('status', ScheduleBlockStatus::Active->value)
                        ->where('effective_end', '>=', $nowStr)
                        ->orderBy('effective_start')
                        ->limit(4),
                ])
                ->orderBy('id')
                ->limit(5)
                ->get();

            $rows = $vehicles->map(function (Vehicle $vehicle) use ($now): array {
                $tiedDriver = $vehicle->driverAssignments->first()?->driver;
                $activeBlock = $vehicle->scheduleBlocks->first(
                    fn ($b): bool => $b->effective_start->lte($now) && $b->effective_end->gte($now)
                );
                $nextBlock = $vehicle->scheduleBlocks->first(
                    fn ($b): bool => $b->effective_start->gt($now)
                );

                return [
                    'unit' => trim($vehicle->public_name.' ('.$vehicle->license_plate.')'),
                    'statusLabel' => $vehicle->status->getLabel(),
                    'driverLabel' => $tiedDriver->public_name ?? 'No tied chauffeur',
                    'activeBlock' => $activeBlock
                        ? $activeBlock->kind->label().' until '.$activeBlock->effective_end->copy()->setTimezone('Asia/Colombo')->format('d M H:i')
                        : 'Clear now',
                    'nextUse' => $nextBlock
                        ? $nextBlock->kind->label().' • '.$nextBlock->effective_start->copy()->setTimezone('Asia/Colombo')->format('d M H:i')
                        : 'No upcoming block in view',
                    'url' => VehicleResource::getUrl('edit', ['record' => $vehicle->id]),
                ];
            })->all();

            return [
                'rows' => $rows,
                'hasError' => false,
                'fleetUrl' => VehicleResource::getUrl('index'),
            ];
        } catch (Throwable) {
            return [
                'rows' => [],
                'hasError' => true,
                'fleetUrl' => VehicleResource::getUrl('index'),
            ];
        }
    }
}
