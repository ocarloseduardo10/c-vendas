<?php

namespace App\Filament\Policies;

use App\Models\Carrier;

/**
 * Política de acesso ao recurso Carrier — apenas administradores.
 */
class CarrierPolicy extends BaseAdminPolicy
{
    // Todas as habilidades herdam a checagem de papel "admin".
}
