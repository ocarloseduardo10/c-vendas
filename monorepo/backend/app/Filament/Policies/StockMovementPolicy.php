<?php

namespace App\Filament\Policies;

use App\Models\StockMovement;

/**
 * Política de acesso ao recurso StockMovement — apenas administradores.
 */
class StockMovementPolicy extends BaseAdminPolicy
{
    // Todas as habilidades herdam a checagem de papel "admin".
}
