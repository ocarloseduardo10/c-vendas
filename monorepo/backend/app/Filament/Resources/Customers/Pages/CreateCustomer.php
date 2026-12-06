<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateCustomer extends CreateRecord
{
    protected static string $resource = CustomerResource::class;

    protected static ?string $title = 'Novo cliente';

    protected function getRedirectUrl(): string
    {
        return CustomerResource::getUrl('index');
    }

    /** Cliente criado pelo painel recebe o papel "customer". */
    protected function afterCreate(): void
    {
        $this->record->assignRole(User::ROLE_CUSTOMER);
    }
}
