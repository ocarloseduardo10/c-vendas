<?php

namespace App\Filament\Resources\Coupons\Pages;

use App\Filament\Resources\Coupons\CouponResource;
use App\Support\Audit;
use Filament\Resources\Pages\EditRecord;

class EditCoupon extends EditRecord
{
    protected static string $resource = CouponResource::class;

    protected static ?string $title = 'Editar cupom';

    protected function getRedirectUrl(): string
    {
        return CouponResource::getUrl('index');
    }

    protected function beforeSave(): void
    {
        if ($this->record->isDirty(['type', 'value'])) {
            Audit::log('coupon.updated', $this->record, [
                'type' => $this->record->getOriginal('type'),
                'value' => $this->record->getOriginal('value'),
            ], [
                'type' => $this->record->type,
                'value' => $this->record->value,
            ]);
        }
    }
}
