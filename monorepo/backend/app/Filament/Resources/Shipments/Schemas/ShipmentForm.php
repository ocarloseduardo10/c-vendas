<?php

namespace App\Filament\Resources\Shipments\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Formulário de envio — dados do frete registrado.
 * O status é atualizado por webhook ou por ações manuais auditáveis.
 */
class ShipmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Envio')
                    ->columns(3)
                    ->schema([
                        Select::make('carrier_id')
                            ->label('Transportadora')
                            ->relationship('carrier', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),

                        TextInput::make('order_number')
                            ->label('Pedido')
                            ->formatStateUsing(fn ($state, $record) => $record?->order?->number ? '#'.$record->order->number : '—')
                            ->readOnly(),

                        TextInput::make('tracking_code')
                            ->label('Código de rastreamento')
                            ->required()
                            ->maxLength(40)
                            ->helperText('Código real fornecido pela transportadora.'),

                        Select::make('status')
                            ->label('Status')
                            ->options(\App\Models\Shipment::STATUSES)
                            ->required(),

                        TextInput::make('service')
                            ->label('Serviço (SEDEX, PAC...)')
                            ->maxLength(60),

                        DatePicker::make('estimated_delivery')
                            ->label('Previsão de entrega')
                            ->helperText('Quando fornecida pela transportadora.'),
                    ]),
            ]);
    }
}
