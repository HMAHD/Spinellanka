<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\ProposalStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Identity\Permission;
use App\Domain\Messaging\Enums\MessageDeliveryStatus;
use App\Domain\Operations\Enums\IncidentSeverity;
use App\Domain\Operations\Enums\IncidentStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Filament\Resources\Operations\Bookings\BookingResource;
use App\Filament\Resources\Operations\Incidents\IncidentResource;
use App\Filament\Resources\Operations\MessageDeliveries\MessageDeliveryResource;
use App\Filament\Resources\Operations\Payments\PaymentTransactionResource;
use App\Models\Booking;
use App\Models\Incident;
use App\Models\MessageDelivery;
use App\Models\PaymentTransaction;
use App\Models\Proposal;
use Carbon\Carbon;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class NeedsAttentionOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->can(Permission::BookingView->value)
            || $user->can(Permission::PaymentView->value)
            || $user->can(Permission::IncidentView->value);
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        if (! $user) {
            return [];
        }

        try {
            $now = Carbon::now('Asia/Colombo');
            $tz = (string) config('app.timezone', 'Asia/Colombo');
            $stats = [];

            if ($user->can(Permission::BookingView->value)) {
                $submittedCount = Booking::query()
                    ->where('status', BookingStatus::Submitted)
                    ->count();

                $underReviewCount = Booking::query()
                    ->where('status', BookingStatus::UnderReview)
                    ->count();

                $expiringProposalsCount = Proposal::query()
                    ->where('status', ProposalStatus::Sent)
                    ->whereNotNull('expires_at')
                    ->where('expires_at', '>', $now)
                    ->where('expires_at', '<=', $now->copy()->addHours(2))
                    ->count();

                $startStr = $now->copy()->setTimezone($tz)->toDateTimeString();
                $endStr = $now->copy()->addHours(48)->setTimezone($tz)->toDateTimeString();

                $unassignedTripsCount = Booking::query()
                    ->where('status', BookingStatus::Confirmed)
                    ->whereIn('service_type', [
                        ServiceType::AirportPickup,
                        ServiceType::AirportTransfer,
                        ServiceType::Ride,
                    ])
                    ->whereNull('assigned_driver_id')
                    ->where(function (Builder $query) use ($startStr, $endStr): void {
                        $query
                            ->whereHas('airportPickupDetail', fn (Builder $q): Builder => $q->whereBetween('arrival_time', [$startStr, $endStr]))
                            ->orWhereHas('airportTransferDetail', fn (Builder $q): Builder => $q->whereBetween('chosen_pickup_time', [$startStr, $endStr]))
                            ->orWhereHas('rideDetail', fn (Builder $q): Builder => $q->whereBetween('pickup_time', [$startStr, $endStr]));
                    })
                    ->count();

                $failedMessagesCount = MessageDelivery::query()
                    ->where('status', MessageDeliveryStatus::Failed)
                    ->count();

                $stats[] = Stat::make('Submitted Requests', (string) $submittedCount)
                    ->description('Awaiting initial staff review')
                    ->descriptionIcon(Heroicon::OutlinedInboxArrowDown)
                    ->color($submittedCount > 0 ? 'warning' : 'gray')
                    ->url(BookingResource::getUrl('index', ['tableFilters' => ['status' => ['value' => BookingStatus::Submitted->value]]]));

                $stats[] = Stat::make('Under Review', (string) $underReviewCount)
                    ->description('In active staff triage')
                    ->descriptionIcon(Heroicon::OutlinedEye)
                    ->color($underReviewCount > 0 ? 'info' : 'gray')
                    ->url(BookingResource::getUrl('index', ['tableFilters' => ['status' => ['value' => BookingStatus::UnderReview->value]]]));

                $stats[] = Stat::make('Proposals Expiring (<2h)', (string) $expiringProposalsCount)
                    ->description('Active guest decision windows')
                    ->descriptionIcon(Heroicon::OutlinedClock)
                    ->color($expiringProposalsCount > 0 ? 'warning' : 'gray')
                    ->url(BookingResource::getUrl('index', ['tableFilters' => ['status' => ['value' => BookingStatus::ProposalSent->value]]]));

                $stats[] = Stat::make('Unassigned Trips (48h)', (string) $unassignedTripsCount)
                    ->description('Confirmed chauffeured pickups')
                    ->descriptionIcon(Heroicon::OutlinedUserMinus)
                    ->color($unassignedTripsCount > 0 ? 'danger' : 'success')
                    ->url(BookingResource::getUrl('index'));

                $stats[] = Stat::make('Failed Message Deliveries', (string) $failedMessagesCount)
                    ->description('Outbox notifications needing retry')
                    ->descriptionIcon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->color($failedMessagesCount > 0 ? 'warning' : 'gray')
                    ->url(MessageDeliveryResource::getUrl('index'));
            }

            if ($user->can(Permission::PaymentView->value)) {
                $staleCutoff = $now->copy()->subMinutes(30);
                $paymentAttentionCount = PaymentTransaction::query()
                    ->where('status', PaymentStatus::Failed)
                    ->orWhere(fn (Builder $q): Builder => $q->where('status', PaymentStatus::Pending)->where('created_at', '<=', $staleCutoff))
                    ->count();

                $stats[] = Stat::make('Payment Attention', (string) $paymentAttentionCount)
                    ->description('Failed or pending >30m')
                    ->descriptionIcon(Heroicon::OutlinedBanknotes)
                    ->color($paymentAttentionCount > 0 ? 'danger' : 'gray')
                    ->url(PaymentTransactionResource::getUrl('index'));
            }

            if ($user->can(Permission::IncidentView->value)) {
                $criticalIncidentsCount = Incident::query()
                    ->where('severity', IncidentSeverity::Critical)
                    ->whereIn('status', [
                        IncidentStatus::Reported,
                        IncidentStatus::Investigating,
                        IncidentStatus::ActionRequired,
                    ])
                    ->count();

                $stats[] = Stat::make('Active Critical Incidents', (string) $criticalIncidentsCount)
                    ->description('Reported, investigating, or action required')
                    ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                    ->color($criticalIncidentsCount > 0 ? 'danger' : 'gray')
                    ->url(IncidentResource::getUrl('index'));
            }

            return $stats;
        } catch (Throwable) {
            return [
                Stat::make('Needs Attention', 'Unavailable')
                    ->description('Operational counts are temporarily unavailable.')
                    ->color('gray'),
            ];
        }
    }
}
