<?php

namespace App\Filament\Policies;

use App\Models\Comment;

/**
 * Política de acesso ao recurso Comment — apenas administradores.
 */
class CommentPolicy extends BaseAdminPolicy
{
    // Todas as habilidades herdam a checagem de papel "admin".
}
