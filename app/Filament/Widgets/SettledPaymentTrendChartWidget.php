<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Identity\Permission;
use App\Domain\Operations\Services\DashboardAnalyticsService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

class SettledPaymentTrendChartWidget extends ChartWidget
{
    protected static bool $isLazy = false;

    protected ?string $heading = 'Settled Payments (Last 30 Days)';

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 1;

    protected string $color = 'success';

    protected ?string $emptyStateHeading = 'No settled payments in the last 30 days';

    protected ?string $emptyStateDescription = 'Only settled transactions appear here. Pending or failed payments are excluded, and currencies are never combined.';

    protected string|\BackedEnum|null $emptyStateIcon = Heroicon::OutlinedBanknotes;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::PaymentView->value);
    }

    public function mount(): void
    {
        $filters = $this->getFilters();
        if (is_array($filters) && $filters !== [] && ($this->filter === null || ! array_key_exists($this->filter, $filters))) {
            $this->filter = (string) array_key_first($filters);
        }
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<scalar, scalar>|null
     */
    protected function getFilters(): ?array
    {
        $currencies = app(DashboardAnalyticsService::class)->availableSettledCurrenciesLast30Days();

        return $currencies !== [] ? $currencies : null;
    }

    public function getDescription(): string|Htmlable|null
    {
        $trend = app(DashboardAnalyticsService::class)->settledPaymentTrendLast30Days($this->filter);
        if ($trend['currency'] === null) {
            return 'No settled transactions recorded in the last 30 days (Asia/Colombo).';
        }

        $formatted = number_format($trend['total_major'], 2);

        return "{$trend['currency']} {$formatted} across {$trend['transaction_count']} settled transactions • {$trend['window_label']}";
    }

    public function getChartAssistiveContent(): string|Htmlable|null
    {
        $trend = app(DashboardAnalyticsService::class)->settledPaymentTrendLast30Days($this->filter);
        if ($trend['currency'] === null) {
            return null;
        }

        $formatted = number_format($trend['total_major'], 2);

        return "Settled payments in {$trend['currency']} only (currencies never mixed): {$trend['currency']} {$formatted} across {$trend['transaction_count']} settled transactions ({$trend['window_label']}).";
    }

    protected function getData(): array
    {
        $trend = app(DashboardAnalyticsService::class)->settledPaymentTrendLast30Days($this->filter);
        if ($trend['currency'] === null) {
            return [];
        }

        return [
            'labels' => $trend['labels'],
            'datasets' => [
                [
                    'label' => "Settled ({$trend['currency']})",
                    'data' => $trend['amounts'],
                    'borderColor' => '#047857',
                    'backgroundColor' => 'rgba(4, 120, 87, 0.14)',
                    'borderWidth' => 2.2,
                    'tension' => 0.25,
                    'fill' => true,
                    'pointRadius' => 2.5,
                ],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => true, 'position' => 'bottom'],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                ],
            ],
        ];
    }
}
