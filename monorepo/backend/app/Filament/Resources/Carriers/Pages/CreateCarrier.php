<?php

namespace App\Filament\Resources\Carriers\Pages;

use App\Filament\Resources\Carriers\CarrierResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCarrier extends CreateRecord
{
    protected static string $resource = CarrierResource::class;

    protected static ?string $title = 'Nova transportadora';

    protected function getRedirectUrl(): string
    {
        return CarrierResource::getUrl('index');
    }

    /** Salva o driver escolhido dentro de config (JSON). */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['config'] = ['driver' => $data['driver'] ?? 'manual'];
        unset($data['driver'], $data['config_json']);

        return $data;
    }
}
