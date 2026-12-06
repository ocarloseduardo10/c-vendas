<?php

namespace App\Filament\Policies;

use App\Models\BlogPost;

/**
 * Política de acesso ao recurso BlogPost — apenas administradores.
 */
class BlogPostPolicy extends BaseAdminPolicy
{
    // Todas as habilidades herdam a checagem de papel "admin".
}
