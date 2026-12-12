<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Identity\Permission;
use App\Domain\Operations\Services\DashboardAnalyticsService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

class BookingPipelineChartWidget extends ChartWidget
{
    protected static bool $isLazy = false;

    protected ?string $heading = 'Booking Pipeline (Last 30 Days)';

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 1;

    protected string $color = 'primary';

    protected ?string $emptyStateHeading = 'No bookings in the last 30 days';

    protected ?string $emptyStateDescription = 'New online and manual booking requests will populate this pipeline automatically.';

    protected string|\BackedEnum|null $emptyStateIcon = Heroicon::OutlinedChartBar;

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
        $summary = app(DashboardAnalyticsService::class)->bookingPipelineLast30Days();

        return $summary['total'] > 0
            ? "{$summary['total']} booking requests • {$summary['window_label']}"
            : '0 booking requests in the last 30 days (Asia/Colombo).';
    }

    public function getChartAssistiveContent(): string|Htmlable|null
    {
        $summary = app(DashboardAnalyticsService::class)->bookingPipelineLast30Days();
        if ($summary['total'] === 0) {
            return null;
        }

        $pairs = [];
        foreach ($summary['labels'] as $i => $label) {
            $pairs[] = "{$label}: {$summary['counts'][$i]}";
        }

        return 'Booking pipeline summary (Asia/Colombo, last 30 days): '.implode(', ', $pairs).'.';
    }

    protected function getData(): array
    {
        $summary = app(DashboardAnalyticsService::class)->bookingPipelineLast30Days();
        if ($summary['total'] === 0) {
            return [];
        }

        return [
            'labels' => $summary['labels'],
            'datasets' => [
                [
                    'label' => 'Requests',
                    'data' => $summary['counts'],
                    'backgroundColor' => '#1d4ed8',
                    'borderColor' => '#93c5fd',
                    'borderWidth' => 1.5,
                    'borderRadius' => 4,
                ],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                ],
            ],
        ];
    }
}
