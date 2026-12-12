<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Identity\Permission;
use App\Domain\Operations\DTOs\AgendaItemDTO;
use App\Domain\Operations\Services\OperationsScheduleProjectionService;
use App\Filament\Pages\OperationsCalendar;
use App\Filament\Resources\Operations\Bookings\BookingResource;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Throwable;

class UpcomingOperationsWidget extends Widget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.upcoming-operations';

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->can(Permission::BookingView->value) || $user?->can(Permission::FleetView->value));
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $canViewBookings = (bool) ($user?->can(Permission::BookingView->value) ?? false);

        try {
            $now = Carbon::now('Asia/Colombo');
            $windowEnd = $now->copy()->addHours(24);
            $agendaByDay = app(OperationsScheduleProjectionService::class)->projectAgenda($now, 2, null);

            $upcoming = [];
            foreach ($agendaByDay as $dayItems) {
                foreach ($dayItems as $item) {
                    if ($item->time->gte($now) && $item->time->lte($windowEnd)) {
                        $upcoming[] = $item;
                    }
                }
            }

            usort($upcoming, fn (AgendaItemDTO $a, AgendaItemDTO $b): int => $a->time->getTimestamp() <=> $b->time->getTimestamp());
            $upcoming = array_slice($upcoming, 0, 10);

            $rows = array_map(function (AgendaItemDTO $item) use ($canViewBookings): array {
                $isRent = $item->service_type === 'rent';

                return [
                    'timeLabel' => $item->time->copy()->setTimezone('Asia/Colombo')->format('d M, h:i A').' (Colombo)',
                    'serviceLabel' => $item->service_label,
                    'vehicleLabel' => trim($item->vehicle_name.' ('.$item->vehicle_plate.')'),
                    'driverLabel' => $isRent ? 'Self-Drive' : ($item->driver_name ?: 'Unassigned'),
                    'routeSummary' => $canViewBookings
                        ? trim($item->origin_text.($item->destination_text ? ' → '.$item->destination_text : ''))
                        : 'Schedule block #'.$item->id,
                    'hasConflict' => $item->has_conflict,
                    'reference' => $canViewBookings ? $item->booking_reference : null,
                    'url' => ($canViewBookings && $item->booking_id)
                        ? BookingResource::getUrl('view', ['record' => $item->booking_id])
                        : null,
                ];
            }, $upcoming);

            return [
                'rows' => $rows,
                'hasError' => false,
                'calendarUrl' => OperationsCalendar::canAccess() ? OperationsCalendar::getUrl() : null,
            ];
        } catch (Throwable) {
            return [
                'rows' => [],
                'hasError' => true,
                'calendarUrl' => OperationsCalendar::canAccess() ? OperationsCalendar::getUrl() : null,
            ];
        }
    }
}
