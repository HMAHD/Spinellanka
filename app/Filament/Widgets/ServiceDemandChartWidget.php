<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Identity\Permission;
use App\Domain\Operations\Services\DashboardAnalyticsService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

class ServiceDemandChartWidget extends ChartWidget
{
    protected static bool $isLazy = false;

    protected ?string $heading = 'Service Demand (Last 30 Days)';

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 1;

    protected string $color = 'warning';

    protected ?string $emptyStateHeading = 'No service demand recorded in the last 30 days';

    protected ?string $emptyStateDescription = 'Requests across Ride, Rent, Airport Transfer, and Airport Pickup appear here once submitted.';

    protected string|\BackedEnum|null $emptyStateIcon = Heroicon::OutlinedChartBarSquare;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::BookingView->value);
    }

    protected function getType(): string
    {
        return 'bar';
    }

    public function getDescription(): string|Htmlable|null
    {
        $summary = app(DashboardAnalyticsService::class)->serviceDemandLast30Days();

        return $summary['total'] > 0
            ? "{$summary['total']} total across Ride, Rent, Transfer & Pickup • {$summary['window_label']}"
            : '0 requests recorded across the four service lines (last 30 days).';
    }

    public function getChartAssistiveContent(): string|Htmlable|null
    {
        $summary = app(DashboardAnalyticsService::class)->serviceDemandLast30Days();
        if ($summary['total'] === 0) {
            return null;
        }

        $pairs = [];
        foreach ($summary['labels'] as $i => $label) {
            $pairs[] = "{$label}: {$summary['counts'][$i]}";
        }

        return '30-day service demand breakdown: '.implode(', ', $pairs).'.';
    }

    protected function getData(): array
    {
        $summary = app(DashboardAnalyticsService::class)->serviceDemandLast30Days();
        if ($summary['total'] === 0) {
            return [];
        }

        return [
            'labels' => $summary['labels'],
            'datasets' => [
                [
                    'label' => 'Bookings by Service',
                    'data' => $summary['counts'],
                    'backgroundColor' => ['#0c1445', '#18235d', '#b45309', '#475569'],
                    'borderColor' => '#0f172a',
                    'borderWidth' => 1.5,
                    'borderRadius' => 4,
                ],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                ],
            ],
        ];
    }
}
