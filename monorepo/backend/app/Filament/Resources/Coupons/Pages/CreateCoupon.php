<?php

namespace App\Filament\Resources\Coupons\Pages;

use App\Filament\Resources\Coupons\CouponResource;
use App\Support\Audit;
use Filament\Resources\Pages\CreateRecord;

class CreateCoupon extends CreateRecord
{
    protected static string $resource = CouponResource::class;

    protected static ?string $title = 'Novo cupom';

    protected function getRedirectUrl(): string
    {
        return CouponResource::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Normaliza o código para maiúsculas.
        $data['code'] = strtoupper($data['code'] ?? '');

        return $data;
    }

    protected function afterCreate(): void
    {
        Audit::log('coupon.created', $this->record, null, [
            'code' => $this->record->code,
            'type' => $this->record->type,
            'value' => $this->record->value,
        ]);
    }
}
