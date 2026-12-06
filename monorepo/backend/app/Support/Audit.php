<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Registro de auditoria (trilha) de alterações sensíveis.
 *
 * Escreve na tabela audit_logs quem alterou, o que alterou (valores
 * antigos/novos) e de onde (IP + user agent). Usado por:
 *  - preços e estoques de produtos;
 *  - status de pedidos e reembolsos;
 *  - cupons (criação/alteração de desconto);
 *  - configurações da loja.
 *
 * Senhas e tokens JAMAIS são gravados (sanitizados em sensitiveKeys()).
 */
class Audit
{
    /**
     * Registra uma ação sobre um modelo.
     *
     * @param  string  $action  Rótulo curto: "product.price_updated", "order.status_changed"...
     * @param  array<string,mixed>|null  $old  Valores antes da alteração.
     * @param  array<string,mixed>|null  $new  Valores depois da alteração.
     */
    public static function log(string $action, ?Model $model = null, ?array $old = null, ?array $new = null): AuditLog
    {
        $user = Auth::user();

        return AuditLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'auditable_type' => $model ? $model->getMorphClass() : null,
            'auditable_id' => $model?->getKey(),
            'old_values' => $old !== null ? self::sanitize($old) : null,
            'new_values' => $new !== null ? self::sanitize($new) : null,
            'ip' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 255),
        ]);
    }

    /**
     * Remove campos sensíveis antes de persistir a trilha.
     */
    private static function sanitize(array $values): array
    {
        $sensitive = ['password', 'password_confirmation', 'remember_token', 'token', 'secret', 'webhook_secret'];

        return collect($values)
            ->except($sensitive)
            ->map(fn ($value) => is_scalar($value) || $value === null ? $value : (array) $value)
            ->all();
    }
}
