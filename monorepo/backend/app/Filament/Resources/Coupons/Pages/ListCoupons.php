<?php

namespace App\Filament\Resources\Coupons\Pages;

use App\Filament\Resources\Coupons\CouponResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCoupons extends ListRecords
{
    protected static string $resource = CouponResource::class;

    protected static ?string $title = 'Cupons e promoções';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo cupom'),
        ];
    }
}
