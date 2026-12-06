<?php

namespace App\Filament\Resources\Carriers\Pages;

use App\Filament\Resources\Carriers\CarrierResource;
use App\Support\Audit;
use Filament\Resources\Pages\EditRecord;

class EditCarrier extends EditRecord
{
    protected static string $resource = CarrierResource::class;

    protected static ?string $title = 'Editar transportadora';

    protected function getRedirectUrl(): string
    {
        return CarrierResource::getUrl('index');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['config'] = array_merge(
            $this->record->config ?? [],
            ['driver' => $data['driver'] ?? 'manual'],
        );
        unset($data['driver'], $data['config_json']);

        return $data;
    }

    protected function beforeSave(): void
    {
        Audit::log('carrier.updated', $this->record, null, [
            'is_active' => $this->record->is_active,
            'driver' => $this->record->driver,
        ]);
    }
}
