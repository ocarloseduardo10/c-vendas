<?php

namespace App\Filament\Resources\Coupons\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Código')
                    ->searchable()
                    ->badge()
                    ->copyable()
                    ->copyMessage('Código copiado!'),

                TextColumn::make('type')
                    ->label('Tipo')
                    ->formatStateUsing(fn ($record) => $record->type === 'percent'
                        ? $record->value.'%'
                        : \App\Support\Money::format($record->value)),

                TextColumn::make('min_subtotal_cents')
                    ->label('Compra mínima')
                    ->formatStateUsing(fn ($state) => $state ? \App\Support\Money::format($state) : '—'),

                TextColumn::make('window')
                    ->label('Validade')
                    ->formatStateUsing(fn ($record) => $record->starts_at?->format('d/m/Y')
                        .' → '
                        .$record->ends_at?->format('d/m/Y'))
                    ->placeholder('sem limite de data'),

                TextColumn::make('usage')
                    ->label('Utilizações')
                    ->formatStateUsing(fn ($record) => $record->usage_limit
                        ? $record->used_count.'/'.$record->usage_limit
                        : (string) $record->used_count)
                    ->badge()
                    ->color(fn ($record) => $record->usage_limit && $record->used_count >= $record->usage_limit ? 'danger' : 'gray'),

                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Ativo'),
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
