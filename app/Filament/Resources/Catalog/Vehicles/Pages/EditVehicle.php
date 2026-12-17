<?php

namespace App\Filament\Resources\Catalog\Vehicles\Pages;

use App\Domain\Catalog\Services\VehicleService;
use App\Filament\Resources\Catalog\Vehicles\VehicleResource;
use App\Models\Vehicle;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class EditVehicle extends EditRecord
{
    protected static string $resource = VehicleResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $data + $this->getRecord()->only(['license_plate', 'vin', 'internal_fleet_id',
            'registration_expiry', 'insurance_expiry', 'internal_notes']);
    }

    protected function afterSave(): void
    {
        $this->data['new_photos'] = [];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Vehicle) {
            throw new InvalidArgumentException('Expected instance of Vehicle');
        }

        return app(VehicleService::class)->updateVehicle($record, $data, auth()->user());
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(function (Model $record): bool {
                    if ($record instanceof Vehicle) {
                        app(VehicleService::class)->deleteVehicle($record, auth()->user());

                        return true;
                    }

                    return false;
                }),
        ];
    }
}
