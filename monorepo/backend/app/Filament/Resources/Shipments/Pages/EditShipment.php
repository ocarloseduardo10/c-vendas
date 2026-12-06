<?php

namespace App\Filament\Resources\Shipments\Pages;

use App\Filament\Resources\Shipments\ShipmentResource;
use Filament\Resources\Pages\EditRecord;

class EditShipment extends EditRecord
{
    protected static string $resource = ShipmentResource::class;

    protected static ?string $title = 'Editar envio';

    protected function getRedirectUrl(): string
    {
        return ShipmentResource::getUrl('view', ['record' => $this->record]);
    }
}
