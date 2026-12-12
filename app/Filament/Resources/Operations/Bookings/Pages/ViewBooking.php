<?php

declare(strict_types=1);

namespace App\Filament\Resources\Operations\Bookings\Pages;

use App\Filament\Resources\Operations\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    public function resolveRecord(int|string $key): Model
    {
        /** @var Booking $record */
        $record = parent::resolveRecord($key);

        return $record->loadMissing([
            'vehicle',
            'assignedDriver',
            'currentDriverAssignment',
            'airportPickupDetail',
            'airportTransferDetail',
            'rideDetail.stops',
            'rentDetail',
            'booker',
            'leadTraveler',
            'currentProposal',
            'scheduleBlock',
            'paymentTransactions',
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            ...BookingResource::primaryLifecycleActions(),
            ActionGroup::make(BookingResource::secondaryLifecycleActions())
                ->label('More actions')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('gray')
                ->button(),
        ];
    }
}
