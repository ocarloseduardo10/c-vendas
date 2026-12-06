<?php

namespace App\Filament\Policies;

use App\Models\Product;

/**
 * Política de acesso ao recurso Product — apenas administradores.
 */
class ProductPolicy extends BaseAdminPolicy
{
    // Todas as habilidades herdam a checagem de papel "admin".
}
