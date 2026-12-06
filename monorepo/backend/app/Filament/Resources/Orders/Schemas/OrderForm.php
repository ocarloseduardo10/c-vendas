<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Formulário de PEDIDO (visualização/edição administrativa).
 *
 * Os valores financeiros (subtotal/desconto/frete/total) são calculados
 * pelo servidor no momento da compra e SÓ-LEITURA aqui — alterações
 * manuais de total são proibidas por segurança.
 */
class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Cliente')
                    ->columns(3)
                    ->schema([
                        TextInput::make('customer_name')->label('Nome')->readOnly(),
                        TextInput::make('customer_email')->label('E-mail')->readOnly()->columnSpan(1),
                        TextInput::make('customer_phone')->label('Telefone')->readOnly(),
                    ]),

                Section::make('Endereço de entrega')
                    ->columns(4)
                    ->schema([
                        TextInput::make('ship_cep')->label('CEP')->readOnly(),
                        TextInput::make('ship_street')->label('Rua/Logradouro')->readOnly()->columnSpan(2),
                        TextInput::make('ship_number')->label('Número')->readOnly(),
                        TextInput::make('ship_complement')->label('Complemento')->readOnly()->columnSpan(2),
                        TextInput::make('ship_district')->label('Bairro')->readOnly(),
                        TextInput::make('ship_city')->label('Cidade')->readOnly(),
                        TextInput::make('ship_uf')->label('UF')->readOnly(),
                    ]),

                Section::make('Pagamento e valores (calculados pelo servidor)')
                    ->description('Totais recalculados no backend a partir do catálogo — nunca editáveis pelo cliente ou painel.')
                    ->columns(4)
                    ->schema([
                        TextInput::make('payment_method')
                            ->label('Forma de pagamento')
                            ->formatStateUsing(fn ($state) => match ($state) {
                                'cartao' => 'Cartão de crédito (tokenizado no gateway)',
                                'boleto' => 'Boleto bancário',
                                'pix' => 'PIX (5% de desconto)',
                                default => $state,
                            })
                            ->readOnly(),
                        TextInput::make('subtotal_cents')
                            ->label('Subtotal')
                            ->formatStateUsing(fn ($state) => \App\Support\Money::format((int) $state))
                            ->readOnly(),
                        TextInput::make('discount_cents')
                            ->label('Descontos')
                            ->formatStateUsing(fn ($state) => \App\Support\Money::format((int) $state))
                            ->readOnly(),
                        TextInput::make('total_cents')
                            ->label('TOTAL')
                            ->formatStateUsing(fn ($state) => \App\Support\Money::format((int) $state))
                            ->readOnly(),
                        TextInput::make('coupon_code')
                            ->label('Cupom aplicado')
                            ->formatStateUsing(fn ($state) => $state ?: '—')
                            ->readOnly(),
                    ]),

                Section::make('Observações')
                    ->schema([
                        Textarea::make('customer_notes')->label('Observações do cliente')->rows(2)->readOnly()->columnSpanFull(),
                        Textarea::make('admin_notes')->label('Observações internas (não visíveis ao cliente)')->rows(3)->columnSpanFull(),
                    ]),

                // Status é alterado por AÇÕES auditáveis na página de visualização
                // (transições válidas + histórico), não por edição direta.
                Section::make('Status atual')
                    ->schema([
                        TextInput::make('status')
                            ->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state)
                            ->readOnly()
                            ->hintIcon('heroicon-m-shield-check')
                            ->hint('Alterado apenas por ações auditáveis na página do pedido'),
                    ]),

                // Envio/rastreamento (gerenciado em Logística → Envios).
                Section::make('Envio e rastreamento')
                    ->visible(fn (?Order $record) => $record?->shipment !== null)
                    ->columns(3)
                    ->schema([
                        TextInput::make('shipment_carrier')
                            ->label('Transportadora')
                            ->formatStateUsing(fn ($state, $record) => $record?->shipment?->carrier?->name ?? '—'),
                        TextInput::make('shipment_tracking_code')
                            ->label('Código de rastreamento')
                            ->formatStateUsing(fn ($state, $record) => $record?->shipment?->tracking_code ?? '—')
                            ->readOnly(),
                        TextInput::make('shipment_status')
                            ->label('Status do envio')
                            ->formatStateUsing(fn ($state, $record) => $record?->shipment?->status_label ?? '—')
                            ->readOnly(),
                        TextInput::make('shipment_estimated')
                            ->label('Previsão de entrega')
                            ->formatStateUsing(fn ($state, $record) => $record?->shipment?->estimated_delivery?->format('d/m/Y') ?? '—')
                            ->readOnly(),
                        TextInput::make('shipment_last_event')
                            ->label('Última movimentação')
                            ->formatStateUsing(fn ($state, $record) => $record?->shipment?->last_event_at?->format('d/m/Y H:i') ?? '—')
                            ->readOnly(),
                    ]),
            ]);
    }
}
