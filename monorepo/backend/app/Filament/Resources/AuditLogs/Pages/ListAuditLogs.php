<?php

namespace App\Filament\Resources\AuditLogs\Pages;

use App\Filament\Resources\AuditLogs\AuditLogResource;
use Filament\Resources\Pages\ListRecords;

class ListAuditLogs extends ListRecords
{
    protected static string $resource = AuditLogResource::class;

    protected static ?string $title = 'Auditoria';

    protected ?string $subheading = 'Trilha de alterações sensíveis: preços, estoque, pedidos, cupons e configurações.';
}
