<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Identity\Permission;
use App\Domain\Operations\Services\DashboardAnalyticsService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

class FleetWorkloadChartWidget extends ChartWidget
{
    protected static bool $isLazy = false;

    protected ?string $heading = 'Fleet Workload (Next 7 Days)';

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 1;

    protected string $color = 'info';

    protected ?string $emptyStateHeading = 'No active fleet units or scheduled blocks';

    protected ?string $emptyStateDescription = 'Confirmed bookings, temporary 15-minute holds, and maintenance blocks across the next 7 Asia/Colombo days will show here.';

    protected string|\BackedEnum|null $emptyStateIcon = Heroicon::OutlinedTruck;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::FleetView->value);
    }

    protected function getType(): string
    {
        return 'bar';
    }

    public function getDescription(): string|Htmlable|null
    {
        $summary = app(DashboardAnalyticsService::class)->fleetWorkloadNext7Days();

        return $summary['total_blocks'] > 0
            ? "{$summary['total_blocks']} active schedule blocks across {$summary['active_vehicles']} active fleet units • {$summary['window_label']}"
            : "{$summary['active_vehicles']} active fleet units • 0 scheduled blocks across {$summary['window_label']}";
    }

    public function getChartAssistiveContent(): string|Htmlable|null
    {
        $summary = app(DashboardAnalyticsService::class)->fleetWorkloadNext7Days();
        if ($summary['active_vehicles'] === 0 && $summary['total_blocks'] === 0) {
            return null;
        }

        $parts = [];
        foreach ($summary['labels'] as $i => $day) {
            $parts[] = "{$day} ({$summary['confirmed'][$i]} confirmed, {$summary['holds'][$i]} holds, {$summary['maintenance'][$i]} maintenance)";
        }

        return 'Next 7 days fleet schedule workload: '.implode('; ', $parts).'.';
    }

    protected function getData(): array
    {
        $summary = app(DashboardAnalyticsService::class)->fleetWorkloadNext7Days();
        if ($summary['active_vehicles'] === 0 && $summary['total_blocks'] === 0) {
            return [];
        }

        return [
            'labels' => $summary['labels'],
            'datasets' => [
                [
                    'label' => 'Confirmed Bookings',
                    'data' => $summary['confirmed'],
                    'backgroundColor' => '#1d4ed8',
                    'borderColor' => '#93c5fd',
                    'borderWidth' => 1.5,
                ],
                [
                    'label' => 'Checkout Holds',
                    'data' => $summary['holds'],
                    'backgroundColor' => '#d97706',
                    'borderColor' => '#fde68a',
                    'borderWidth' => 1.5,
                ],
                [
                    'label' => 'Maintenance',
                    'data' => $summary['maintenance'],
                    'backgroundColor' => '#64748b',
                    'borderColor' => '#cbd5e1',
                    'borderWidth' => 1.5,
                ],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
            'scales' => [
                'x' => ['stacked' => true],
                'y' => [
                    'stacked' => true,
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                ],
            ],
        ];
    }
}
