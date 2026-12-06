<?php

namespace App\Filament\Resources\Brands\Pages;

use App\Filament\Resources\Brands\BrandResource;
use Filament\Resources\Pages\EditRecord;

class EditBrand extends EditRecord
{
    protected static string $resource = BrandResource::class;

    protected static ?string $title = 'Editar marca';

    protected function getRedirectUrl(): string
    {
        return BrandResource::getUrl('index');
    }
}
