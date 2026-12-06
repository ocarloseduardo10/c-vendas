<?php

namespace App\Filament\Policies;

use App\Models\Shipment;

/**
 * Política de acesso ao recurso Shipment — apenas administradores.
 */
class ShipmentPolicy extends BaseAdminPolicy
{
    // Todas as habilidades herdam a checagem de papel "admin".
}
