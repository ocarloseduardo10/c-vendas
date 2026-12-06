<?php

namespace App\Filament\Resources\Shipments\Pages;

use App\Filament\Resources\Shipments\ShipmentResource;
use App\Models\Shipment;
use Filament\Resources\Pages\ViewRecord;

class ViewShipment extends ViewRecord
{
    protected static string $resource = ShipmentResource::class;

    public function getTitle(): string
    {
        /** @var Shipment $shipment */
        $shipment = $this->record;

        return 'Envio #'.$shipment->order?->number.' · '.$shipment->carrier?->name;
    }

    /** Instruções de configuração do webhook desta transportadora. */
    protected function getFooterWidgets(): array
    {
        return [];
    }
}
