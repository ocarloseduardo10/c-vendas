<?php

namespace App\Filament\Policies;


/**
 * Política de clientes — apenas administradores.
 * Protege inclusive a listagem de todos os clientes da base.
 */
class UserPolicy extends BaseAdminPolicy
{
    // Herda: somente admin.
}
