<?php

namespace App\Filament\Resources\Shipments\RelationManagers;

use App\Models\Shipment;
use App\Services\TrackingService;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Actions\CreateAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Histórico de movimentações de rastreamento do envio.
 *
 * Novos eventos entram por WEBHOOK (transportadora) ou manualmente pelo
 * lojista (ação abaixo) — sempre pela TrackingService, que garante
 * idempotência, atualização de status e notificação do cliente.
 */
class TrackingEventsRelationManager extends RelationManager
{
    protected static string $relationship = 'events';

    public function table(Table $table): Table
    {
        /** @var Shipment $shipment */
        $shipment = $this->getOwnerRecord();

        return $table
            ->recordTitleAttribute('description')
            ->heading('Histórico de movimentações')
            ->defaultSort('occurred_at', 'desc')
            ->columns([
                TextColumn::make('occurred_at')
                    ->label('Quando')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => Shipment::STATUSES[$state] ?? $state),

                TextColumn::make('description')
                    ->label('Movimentação')
                    ->wrap(),

                TextColumn::make('location')
                    ->label('Local')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->headerActions([
                CreateAction::make('registrarMovimentacao')
                    ->label('Registrar movimentação')
                    ->icon('heroicon-m-plus-circle')
                    ->modalHeading('Registrar movimentação (manual)')
                    ->modalDescription('Use quando a transportadora NÃO envia webhook. A movimentação entra no histórico oficial do envio e notifica o cliente.')
                    ->form([
                        Select::make('status')
                            ->label('Status')
                            ->options(Shipment::STATUSES)
                            ->required(),
                        Textarea::make('description')
                            ->label('Descrição da movimentação')
                            ->required()
                            ->minLength(3)
                            ->maxLength(300)
                            ->placeholder('Ex.: Objeto encaminhado para a unidade de distribuição'),
                        TextInput::make('location')
                            ->label('Local (se informado pela transportadora)')
                            ->maxLength(120)
                            ->placeholder('Ex.: CTE Brasília/DF'),
                        DateTimePicker::make('occurred_at')
                            ->label('Data/hora da movimentação')
                            ->default(now())
                            ->required(),
                    ])
                    ->using(function (array $data) use ($shipment): \App\Models\TrackingEvent {
                        $result = app(TrackingService::class)->processEvent($shipment->carrier, [
                            'tracking_code' => $shipment->tracking_code,
                            'carrier_event_id' => 'manual-'.uniqid(),
                            'status' => $data['status'],
                            'description' => $data['description'],
                            'location' => $data['location'] ?? null,
                            'occurred_at' => $data['occurred_at'],
                            'raw' => ['source' => 'manual', 'user' => auth()->user()?->email],
                        ]);

                        Notification::make()
                            ->title('Movimentação registrada')
                            ->body('O status do envio foi atualizado e o cliente foi notificado.')
                            ->success()
                            ->send();

                        return $result['event'];
                    }),
            ]);
    }
}
