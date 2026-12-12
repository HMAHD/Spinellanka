<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Identity\Permission;
use App\Domain\Operations\DTOs\OperationalAlertDTO;
use App\Domain\Operations\Services\OperationsAlertService;
use App\Filament\Pages\OperationsCalendar;
use App\Filament\Resources\Catalog\Drivers\DriverResource;
use App\Filament\Resources\Catalog\Vehicles\VehicleResource;
use App\Filament\Resources\Operations\Bookings\BookingResource;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Throwable;

class OperationalAlertsWidget extends Widget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.operational-alerts';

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
        $canViewFleet = (bool) ($user?->can(Permission::FleetView->value) ?? false);

        try {
            $now = Carbon::now('Asia/Colombo');
            $horizon = $now->copy()->addHours(48);
            $alertService = app(OperationsAlertService::class);

            $alerts = $canViewBookings
                ? $alertService->getActiveAlerts($now, $horizon, 10)
                : $alertService->getConflictAlerts($now, $horizon, 10);

            $alerts = array_slice($alerts, 0, 10);

            $rows = array_map(function (OperationalAlertDTO $alert) use ($canViewBookings, $canViewFleet): array {
                $url = null;
                $linkLabel = null;

                if ($alert->booking_id && $canViewBookings) {
                    $url = BookingResource::getUrl('view', ['record' => $alert->booking_id]);
                    $linkLabel = $alert->booking_reference ?? 'Open booking';
                } elseif ($alert->vehicle_id && $canViewFleet) {
                    $url = VehicleResource::getUrl('edit', ['record' => $alert->vehicle_id]);
                    $linkLabel = 'Open vehicle';
                } elseif ($alert->driver_id && $canViewFleet) {
                    $url = DriverResource::getUrl('edit', ['record' => $alert->driver_id]);
                    $linkLabel = 'Open chauffeur';
                }

                return [
                    'severity' => $alert->severity,
                    'title' => $alert->title,
                    'description' => $alert->description,
                    'category' => $alert->category,
                    'url' => $url,
                    'linkLabel' => $linkLabel,
                ];
            }, $alerts);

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
