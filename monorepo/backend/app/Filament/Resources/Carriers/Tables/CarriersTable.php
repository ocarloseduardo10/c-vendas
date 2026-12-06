<?php

namespace App\Filament\Resources\Carriers\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CarriersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Transportadora')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('driver')
                    ->label('Driver')
                    ->formatStateUsing(fn ($record) => $record->driver)
                    ->badge()
                    ->color('gray'),

                TextColumn::make('shipments_count')
                    ->counts('shipments')
                    ->label('Envios')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('webhook_url')
                    ->label('URL do webhook')
                    ->formatStateUsing(fn ($record) => url('/api/webhooks/logistics/'.$record->slug))
                    ->limit(40)
                    ->copyable()
                    ->copyMessage('URL copiada!'),

                IconColumn::make('is_active')
                    ->label('Ativa')
                    ->boolean(),

                IconColumn::make('supports_tracking')
                    ->label('Rastreio')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Ativa'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
