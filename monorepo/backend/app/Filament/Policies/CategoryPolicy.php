<?php

namespace App\Filament\Policies;

use App\Models\Category;

/**
 * Política de acesso ao recurso Category — apenas administradores.
 */
class CategoryPolicy extends BaseAdminPolicy
{
    // Todas as habilidades herdam a checagem de papel "admin".
}
