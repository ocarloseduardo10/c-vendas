<?php

namespace App\Filament\Policies;

use App\Models\Order;

/**
 * Política de acesso ao recurso Order — apenas administradores.
 */
class OrderPolicy extends BaseAdminPolicy
{
    // Todas as habilidades herdam a checagem de papel "admin".
}
