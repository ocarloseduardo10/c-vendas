<?php

namespace App\Filament\Resources\Brands\Pages;

use App\Filament\Resources\Brands\BrandResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBrand extends CreateRecord
{
    protected static string $resource = BrandResource::class;

    protected static ?string $title = 'Nova marca';

    protected function getRedirectUrl(): string
    {
        return BrandResource::getUrl('index');
    }
}
