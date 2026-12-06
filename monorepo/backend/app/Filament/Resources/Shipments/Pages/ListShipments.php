<?php

namespace App\Filament\Resources\Shipments\Pages;

use App\Filament\Resources\Shipments\ShipmentResource;
use Filament\Resources\Pages\ListRecords;

class ListShipments extends ListRecords
{
    protected static string $resource = ShipmentResource::class;

    protected static ?string $title = 'Envios e rastreamento';

    protected ?string $subheading = 'Aguardando envio, em trânsito, entregues, atrasados e com ocorrência.';
}
