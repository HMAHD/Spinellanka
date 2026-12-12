<?php

declare(strict_types=1);

namespace App\Domain\Operations\Services;

use App\Domain\Availability\Enums\ScheduleBlockKind;
use App\Domain\Availability\Enums\ScheduleBlockStatus;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Catalog\Enums\VehicleStatus;
use App\Domain\Identity\Permission;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Models\Vehicle;
use App\Models\VehicleScheduleBlock;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardAnalyticsService
{
    /**
     * Bounded 30-day booking pipeline counts grouped by status (requires BookingView).
     *
     * @return array{labels: list<string>, counts: list<int>, total: int, window_label: string}
     */
    public function bookingPipelineLast30Days(): array
    {
        $user = auth()->user();
        if (! $user || ! $user->can(Permission::BookingView->value)) {
            return ['labels' => [], 'counts' => [], 'total' => 0, 'window_label' => 'Last 30 days (Asia/Colombo)'];
        }

        $tz = (string) config('app.timezone', 'Asia/Colombo');
        $endColombo = Carbon::now('Asia/Colombo')->endOfDay();
        $startColombo = Carbon::now('Asia/Colombo')->subDays(29)->startOfDay();

        $rows = Booking::query()
            ->whereBetween('created_at', [
                $startColombo->copy()->setTimezone($tz),
                $endColombo->copy()->setTimezone($tz),
            ])
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $labels = [];
        $counts = [];
        $total = 0;

        foreach (BookingStatus::cases() as $status) {
            $count = (int) ($rows[$status->value] ?? 0);
            if ($count === 0) {
                continue;
            }
            $labels[] = $status->label();
            $counts[] = $count;
            $total += $count;
        }

        return [
            'labels' => $labels,
            'counts' => $counts,
            'total' => $total,
            'window_label' => $startColombo->format('d M').' – '.$endColombo->format('d M Y').' (Asia/Colombo)',
        ];
    }

    /**
     * Bounded 30-day booking demand grouped by canonical Spinellanka service line (requires BookingView).
     *
     * @return array{labels: list<string>, counts: list<int>, total: int, window_label: string}
     */
    public function serviceDemandLast30Days(): array
    {
        $user = auth()->user();
        if (! $user || ! $user->can(Permission::BookingView->value)) {
            return ['labels' => [], 'counts' => [], 'total' => 0, 'window_label' => 'Last 30 days (Asia/Colombo)'];
        }

        $tz = (string) config('app.timezone', 'Asia/Colombo');
        $endColombo = Carbon::now('Asia/Colombo')->endOfDay();
        $startColombo = Carbon::now('Asia/Colombo')->subDays(29)->startOfDay();

        $rows = Booking::query()
            ->whereBetween('created_at', [
                $startColombo->copy()->setTimezone($tz),
                $endColombo->copy()->setTimezone($tz),
            ])
            ->selectRaw('service_type, count(*) as aggregate')
            ->groupBy('service_type')
            ->pluck('aggregate', 'service_type')
            ->all();

        $labels = [];
        $counts = [];
        $total = 0;

        foreach (ServiceType::displayOrder() as $serviceType) {
            $count = (int) ($rows[$serviceType->value] ?? 0);
            $labels[] = $serviceType->label();
            $counts[] = $count;
            $total += $count;
        }

        return [
            'labels' => $labels,
            'counts' => $counts,
            'total' => $total,
            'window_label' => $startColombo->format('d M').' – '.$endColombo->format('d M Y').' (Asia/Colombo)',
        ];
    }

    /**
     * Bounded next-7-day fleet schedule workload by day and block kind (requires FleetView).
     *
     * @return array{
     *     labels: list<string>,
     *     confirmed: list<int>,
     *     holds: list<int>,
     *     maintenance: list<int>,
     *     active_vehicles: int,
     *     total_blocks: int,
     *     window_label: string,
     * }
     */
    public function fleetWorkloadNext7Days(): array
    {
        $user = auth()->user();
        if (! $user || ! $user->can(Permission::FleetView->value)) {
            return [
                'labels' => [],
                'confirmed' => [],
                'holds' => [],
                'maintenance' => [],
                'active_vehicles' => 0,
                'total_blocks' => 0,
                'window_label' => 'Next 7 days (Asia/Colombo)',
            ];
        }

        $tz = (string) config('app.timezone', 'Asia/Colombo');
        $startColombo = Carbon::now('Asia/Colombo')->startOfDay();
        $endColombo = $startColombo->copy()->addDays(6)->endOfDay();

        $activeVehicles = Vehicle::query()
            ->where('status', VehicleStatus::Active)
            ->count();

        $blocks = VehicleScheduleBlock::query()
            ->where('status', ScheduleBlockStatus::Active->value)
            ->where('effective_end', '>=', $startColombo->copy()->setTimezone($tz)->toDateTimeString())
            ->where('effective_start', '<=', $endColombo->copy()->setTimezone($tz)->toDateTimeString())
            ->select(['kind', 'effective_start', 'effective_end'])
            ->get();

        $labels = [];
        $confirmed = [];
        $holds = [];
        $maintenance = [];
        $totalBlocks = 0;

        for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
            $dayStart = $startColombo->copy()->addDays($dayOffset);
            $dayEnd = $dayStart->copy()->endOfDay();
            $labels[] = $dayStart->format('D d M');

            $dayConfirmed = 0;
            $dayHold = 0;
            $dayMaint = 0;

            foreach ($blocks as $block) {
                $effStart = $block->effective_start->copy()->setTimezone('Asia/Colombo');
                $effEnd = $block->effective_end->copy()->setTimezone('Asia/Colombo');

                if ($effEnd->lt($dayStart) || $effStart->gt($dayEnd)) {
                    continue;
                }

                if (in_array($block->kind, [
                    ScheduleBlockKind::ConfirmedBooking,
                    ScheduleBlockKind::InProgress,
                    ScheduleBlockKind::Handover,
                    ScheduleBlockKind::Return,
                ], true)) {
                    $dayConfirmed++;
                    $totalBlocks++;
                } elseif ($block->kind->isHold() || $block->kind === ScheduleBlockKind::SubmittedRequest) {
                    $dayHold++;
                    $totalBlocks++;
                } elseif (in_array($block->kind, [
                    ScheduleBlockKind::Maintenance,
                    ScheduleBlockKind::ManualBlock,
                    ScheduleBlockKind::DriverUnavailability,
                    ScheduleBlockKind::Buffer,
                ], true)) {
                    $dayMaint++;
                    $totalBlocks++;
                }
            }

            $confirmed[] = $dayConfirmed;
            $holds[] = $dayHold;
            $maintenance[] = $dayMaint;
        }

        return [
            'labels' => $labels,
            'confirmed' => $confirmed,
            'holds' => $holds,
            'maintenance' => $maintenance,
            'active_vehicles' => $activeVehicles,
            'total_blocks' => $totalBlocks,
            'window_label' => $startColombo->format('d M').' – '.$endColombo->format('d M Y').' (Asia/Colombo)',
        ];
    }

    /**
     * Distinct currencies present among settled transactions in the bounded 30-day window (requires PaymentView).
     *
     * @return array<string, string>
     */
    public function availableSettledCurrenciesLast30Days(): array
    {
        $user = auth()->user();
        if (! $user || ! $user->can(Permission::PaymentView->value)) {
            return [];
        }

        $tz = (string) config('app.timezone', 'Asia/Colombo');
        $endColombo = Carbon::now('Asia/Colombo')->endOfDay();
        $startColombo = Carbon::now('Asia/Colombo')->subDays(29)->startOfDay();

        $currencies = PaymentTransaction::query()
            ->whereIn('status', [
                PaymentStatus::Completed->value,
                PaymentStatus::PartiallyRefunded->value,
                PaymentStatus::Refunded->value,
            ])
            ->whereBetween(DB::raw('COALESCE(settled_at, created_at)'), [
                $startColombo->copy()->setTimezone($tz)->toDateTimeString(),
                $endColombo->copy()->setTimezone($tz)->toDateTimeString(),
            ])
            ->select('currency')
            ->distinct()
            ->orderBy('currency')
            ->pluck('currency')
            ->map(static fn (mixed $c): string => strtoupper(trim((string) $c)))
            ->filter()
            ->values()
            ->all();

        $options = [];
        if (in_array('USD', $currencies, true)) {
            $options['USD'] = 'USD (Primary)';
        }
        foreach ($currencies as $cur) {
            if ($cur === 'USD') {
                continue;
            }
            $options[$cur] = $cur;
        }

        return $options;
    }

    /**
     * Bounded 30-day daily settled transaction trend strictly for one currency (requires PaymentView).
     * Never merges multiple currencies into one total.
     *
     * @return array{
     *     currency: ?string,
     *     labels: list<string>,
     *     amounts: list<float>,
     *     total_major: float,
     *     transaction_count: int,
     *     window_label: string,
     * }
     */
    public function settledPaymentTrendLast30Days(?string $currency = null): array
    {
        $user = auth()->user();
        if (! $user || ! $user->can(Permission::PaymentView->value)) {
            return [
                'currency' => null,
                'labels' => [],
                'amounts' => [],
                'total_major' => 0.0,
                'transaction_count' => 0,
                'window_label' => 'Last 30 days (Asia/Colombo)',
            ];
        }

        $currencies = $this->availableSettledCurrenciesLast30Days();
        if ($currencies === []) {
            return [
                'currency' => null,
                'labels' => [],
                'amounts' => [],
                'total_major' => 0.0,
                'transaction_count' => 0,
                'window_label' => 'Last 30 days (Asia/Colombo)',
            ];
        }

        $selectedCurrency = strtoupper(trim((string) ($currency ?? '')));
        if ($selectedCurrency === '' || ! array_key_exists($selectedCurrency, $currencies)) {
            $selectedCurrency = array_key_exists('USD', $currencies) ? 'USD' : (string) array_key_first($currencies);
        }

        $tz = (string) config('app.timezone', 'Asia/Colombo');
        $endColombo = Carbon::now('Asia/Colombo')->endOfDay();
        $startColombo = Carbon::now('Asia/Colombo')->subDays(29)->startOfDay();

        $rows = PaymentTransaction::query()
            ->where('currency', $selectedCurrency)
            ->whereIn('status', [
                PaymentStatus::Completed->value,
                PaymentStatus::PartiallyRefunded->value,
                PaymentStatus::Refunded->value,
            ])
            ->whereBetween(DB::raw('COALESCE(settled_at, created_at)'), [
                $startColombo->copy()->setTimezone($tz)->toDateTimeString(),
                $endColombo->copy()->setTimezone($tz)->toDateTimeString(),
            ])
            ->select(['amount_minor_units', 'settled_at', 'created_at'])
            ->get();

        $dailyMinor = [];
        for ($i = 0; $i < 30; $i++) {
            $dayKey = $startColombo->copy()->addDays($i)->format('Y-m-d');
            $dailyMinor[$dayKey] = 0;
        }

        $totalMinor = 0;
        foreach ($rows as $row) {
            $ts = ($row->settled_at ?? $row->created_at)?->copy()->setTimezone('Asia/Colombo');
            if ($ts === null) {
                continue;
            }
            $dayKey = $ts->format('Y-m-d');
            if (! array_key_exists($dayKey, $dailyMinor)) {
                continue;
            }
            $dailyMinor[$dayKey] += (int) $row->amount_minor_units;
            $totalMinor += (int) $row->amount_minor_units;
        }

        $labels = [];
        $amounts = [];
        foreach ($dailyMinor as $dayKey => $minor) {
            $labels[] = Carbon::parse($dayKey, 'Asia/Colombo')->format('d M');
            $amounts[] = round($minor / 100, 2);
        }

        return [
            'currency' => $selectedCurrency,
            'labels' => $labels,
            'amounts' => $amounts,
            'total_major' => round($totalMinor / 100, 2),
            'transaction_count' => $rows->count(),
            'window_label' => $startColombo->format('d M').' – '.$endColombo->format('d M Y').' (Asia/Colombo)',
        ];
    }
}
