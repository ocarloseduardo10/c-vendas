<?php

namespace App\Filament\Resources\Coupons\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Cupons de desconto — percentual ou fixo (em reais no formulário,
 * centavos no banco), com validade, compra mínima e limite de uso.
 */
class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Regras do cupom')
                    ->description('O desconto é SEMPRE recalculado no servidor no fechamento do pedido.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label('Código')
                            ->required()
                            ->minLength(3)
                            ->maxLength(40)
                            ->unique(ignoreRecord: true)
                            ->prefix('#')
                            ->rule('alpha_dash')
                            ->helperText('Ex.: BEMVINDO10 — o cliente digita no checkout.'),

                        Select::make('type')
                            ->label('Tipo de desconto')
                            ->options([
                                'percent' => 'Percentual (%)',
                                'fixed' => 'Valor fixo (R$)',
                            ])
                            ->required()
                            ->default('percent')
                            ->live(),

                        TextInput::make('value')
                            ->label(fn (Get $get) => $get('type') === 'fixed' ? 'Valor do desconto (R$)' : 'Percentual de desconto (%)')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(fn (Get $get) => $get('type') === 'percent' ? 90 : 100000)
                            ->helperText(fn (Get $get) => $get('type') === 'fixed'
                                ? 'Ex.: 25 = R$ 25,00 de desconto.'
                                : 'Ex.: 10 = 10% de desconto (máx. 90%).'),

                        TextInput::make('min_subtotal_reais')
                            ->label('Compra mínima (R$, opcional)')
                            ->numeric()
                            ->minValue(0)
                            ->dehydrated(fn ($state) => filled($state))
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? \App\Support\Money::toCents((float) $state) : null),

                        DateTimePicker::make('starts_at')
                            ->label('Válido a partir de'),

                        DateTimePicker::make('ends_at')
                            ->label('Válido até')
                            ->after('starts_at'),

                        TextInput::make('usage_limit')
                            ->label('Limite total de utilizações (opcional)')
                            ->numeric()
                            ->minValue(1)
                            ->helperText('Vazio = ilimitado dentro da validade.'),

                        Grid::make(2)->schema([
                            TextInput::make('used_count')
                                ->label('Utilizações')
                                ->readOnly()
                                ->default(0)
                                ->dehydrated(false),

                            Toggle::make('is_active')
                                ->label('Cupom ativo')
                                ->default(true),
                        ]),
                    ]),
            ]);
    }
}
