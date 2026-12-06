<?php

namespace App\Filament\Policies;

use App\Models\User;

/**
 * Policy base do painel: apenas administradores podem gerenciar.
 * Clientes da loja NUNCA acessam o painel (nem via API).
 */
abstract class BaseAdminPolicy
{
    protected function isAdmin(?User $user): bool
    {
        return $user !== null && $user->hasRole(User::ROLE_ADMIN);
    }

    public function viewAny(?User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(?User $user, $record): bool
    {
        return $this->isAdmin($user);
    }

    public function create(?User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(?User $user, $record): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(?User $user, $record): bool
    {
        return $this->isAdmin($user);
    }

    public function deleteAny(?User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function forceDelete(?User $user, $record): bool
    {
        return $this->isAdmin($user);
    }

    public function forceDeleteAny(?User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function restore(?User $user, $record): bool
    {
        return $this->isAdmin($user);
    }

    public function restoreAny(?User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function replicate(?User $user, $record): bool
    {
        return $this->isAdmin($user);
    }

    public function reorder(?User $user): bool
    {
        return $this->isAdmin($user);
    }
}
