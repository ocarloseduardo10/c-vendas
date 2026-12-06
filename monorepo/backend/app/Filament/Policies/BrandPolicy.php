<?php

namespace App\Filament\Policies;

use App\Models\Brand;

/**
 * Política de acesso ao recurso Brand — apenas administradores.
 */
class BrandPolicy extends BaseAdminPolicy
{
    // Todas as habilidades herdam a checagem de papel "admin".
}
