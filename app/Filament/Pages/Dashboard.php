<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Identity\Permission;
use App\Filament\Widgets\BookingPipelineChartWidget;
use App\Filament\Widgets\FleetReadinessWidget;
use App\Filament\Widgets\FleetWorkloadChartWidget;
use App\Filament\Widgets\NeedsAttentionOverview;
use App\Filament\Widgets\OperationalAlertsWidget;
use App\Filament\Widgets\ServiceDemandChartWidget;
use App\Filament\Widgets\SettledPaymentTrendChartWidget;
use App\Filament\Widgets\UpcomingOperationsWidget;
use Filament\Pages\Dashboard as BaseDashboard;
use UnitEnum;

class Dashboard extends BaseDashboard
{
    protected static UnitEnum|string|null $navigationGroup = 'Overview';

    protected static ?int $navigationSort = 1;

    public function getColumns(): int|array
    {
        return [
            'default' => 1,
            'lg' => 2,
        ];
    }

    public function getWidgets(): array
    {
        $widgets = [
            NeedsAttentionOverview::class,
            OperationalAlertsWidget::class,
            UpcomingOperationsWidget::class,
            FleetReadinessWidget::class,
        ];

        $user = auth()->user();
        if (! $user) {
            return $widgets;
        }

        $charts = [];
        $hasBooking = $user->can(Permission::BookingView->value);
        $hasFleet = $user->can(Permission::FleetView->value);
        $hasPayment = $user->can(Permission::PaymentView->value);

        if ($hasBooking) {
            $charts[] = BookingPipelineChartWidget::class;
            if (! $hasFleet || ! $hasPayment) {
                $charts[] = ServiceDemandChartWidget::class;
            }
        }
        if ($hasFleet) {
            $charts[] = FleetWorkloadChartWidget::class;
        }
        if ($hasPayment) {
            $charts[] = SettledPaymentTrendChartWidget::class;
        }

        return array_merge($widgets, array_slice($charts, 0, 3));
    }
}
