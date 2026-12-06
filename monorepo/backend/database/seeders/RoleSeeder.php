<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Papéis e permissões da plataforma.
 *
 *  - admin    → acesso ao painel Filament + rotas administrativas;
 *  - customer → cliente da loja (acesso apenas aos próprios dados via API).
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Reseta cache de permissões do spatie.
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $admin = Role::findOrCreate('admin', 'web');
        $customer = Role::findOrCreate('customer', 'web');

        // Permissões granulares (extensíveis por recurso).
        $permissions = [
            'admin.panel.access',
            'products.manage',
            'orders.manage',
            'customers.manage',
            'coupons.manage',
            'stock.manage',
            'blog.manage',
            'logistics.manage',
            'settings.manage',
        ];

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $admin->syncPermissions($permissions);
        // Cliente: nenhuma permissão administrativa.
        $customer->syncPermissions([]);

        $this->command?->info('Papéis criados: admin, customer.');
    }
}
