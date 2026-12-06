<?php

namespace App\Filament\Policies;

use App\Models\AuditLog;

/**
 * Política de acesso ao recurso AuditLog — apenas administradores.
 */
class AuditLogPolicy extends BaseAdminPolicy
{
    // Todas as habilidades herdam a checagem de papel "admin".
}
