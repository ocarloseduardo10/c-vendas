<?php

namespace App\Filament\Policies;

use App\Models\Coupon;

/**
 * Política de acesso ao recurso Coupon — apenas administradores.
 */
class CouponPolicy extends BaseAdminPolicy
{
    // Todas as habilidades herdam a checagem de papel "admin".
}
