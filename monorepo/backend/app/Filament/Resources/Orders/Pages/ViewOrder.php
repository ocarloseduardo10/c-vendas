<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Carrier;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Shipment;
use App\Support\Audit;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Validation\ValidationException;

/**
 * Página de detalhe do pedido — onde o fluxo operacional acontece:
 *  - transições de status auditáveis (aprovar pagamento, preparar, cancelar, reembolsar);
 *  - registro do envio (transportadora + código de rastreamento);
 *  - histórico completo de alterações.
 */
class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'Detalhes do pedido';

    public function getTitle(): string
    {
        /** @var Order $order */
        $order = $this->record;

        return "Pedido #{$order->number}";
    }

    protected function getHeaderActions(): array
    {
        /** @var Order $order */
        $order = $this->record;

        $actions = [];

        // --- Transições de status ---
        foreach (Order::TRANSITIONS[$order->status] ?? [] as $to) {
            $actions[] = $this->transitionAction($order, $to);
        }

        // --- Registrar envio (transportadora + rastreio) ---
        if (in_array($order->status, [Order::STATUS_PAID, Order::STATUS_PREPARED], true) && ! $order->shipment) {
            $actions[] = Action::make('createShipment')
                ->label('Registrar envio')
                ->icon('heroicon-m-truck')
                ->color('info')
                ->form([
                    Select::make('carrier_id')
                        ->label('Transportadora')
                        ->options(Carrier::active()->pluck('name', 'id'))
                        ->required()
                        ->default(Carrier::active()->first()?->id),
                    TextInput::make('service')
                        ->label('Serviço (ex.: SEDEX, PAC)')
                        ->maxLength(60),
                    TextInput::make('tracking_code')
                        ->label('Código de rastreamento')
                        ->required()
                        ->minLength(8)
                        ->maxLength(40)
                        ->helperText('Código fornecido pela transportadora (ex.: SS123456789BR).'),
                    DatePicker::make('estimated_delivery')
                        ->label('Previsão de entrega')
                        ->minDate(now()->toDateString()),
                ])
                ->action(function (array $data) use ($order): void {
                    $this->createShipment($order, $data);
                });
        }

        return $actions;
    }

    private function transitionAction(Order $order, string $to): Action
    {
        [$label, $icon, $color, $confirm] = match ($to) {
            Order::STATUS_PAID => ['Aprovar pagamento', 'heroicon-m-credit-card', 'success', false],
            Order::STATUS_PREPARED => ['Marcar como preparado', 'heroicon-m-archive-box', 'info', false],
            Order::STATUS_SHIPPED => ['Marcar como enviado', 'heroicon-m-paper-airplane', 'info', false],
            Order::STATUS_DELIVERED => ['Marcar como entregue', 'heroicon-m-check-badge', 'success', false],
            Order::STATUS_CANCELED => ['Cancelar pedido', 'heroicon-m-x-circle', 'danger', true],
            Order::STATUS_REFUNDED => ['Reembolsar', 'heroicon-m-arrow-uturn-left', 'warning', true],
            default => [$to, 'heroicon-m-adjustments-horizontal', 'gray', false],
        };

        return Action::make('status_'.$to)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->requiresConfirmation($confirm)
            ->form($confirm ? [
                Textarea::make('note')
                    ->label('Motivo (registrado no histórico e na auditoria)')
                    ->required()
                    ->minLength(5)
                    ->maxLength(300),
            ] : [])
            ->action(function (array $data) use ($order, $to): void {
                $this->transitionStatus($order, $to, $data['note'] ?? null);
            });
    }

    private function transitionStatus(Order $order, string $to, ?string $note): void
    {
        if (! $order->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => "Transição de '{$order->status}' para '{$to}' não é permitida.",
            ]);
        }

        $from = $order->status;
        $order->status = $to;

        if ($to === Order::STATUS_SHIPPED) {
            $order->shipped_at ??= now();
        }
        if ($to === Order::STATUS_DELIVERED) {
            $order->delivered_at ??= now();
        }

        $order->save();

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note ?? 'Atualização pelo painel administrativo.',
            'user_id' => auth()->id(),
        ]);

        Audit::log('order.status_changed', $order, ['status' => $from], ['status' => $to]);

        Notification::make()
            ->title('Status atualizado')
            ->body("Pedido #{$order->number}: ".Order::STATUSES[$to])
            ->success()
            ->send();

        $this->refreshRecord();
    }

    private function createShipment(Order $order, array $data): void
    {
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'carrier_id' => $data['carrier_id'],
            'tracking_code' => strtoupper(trim($data['tracking_code'])),
            'service' => $data['service'] ?? null,
            'status' => Shipment::STATUS_LABEL_CREATED,
            'estimated_delivery' => $data['estimated_delivery'] ?? null,
            'shipped_at' => now(),
        ]);

        // Avança o pedido para "enviado" + histórico.
        $from = $order->status;
        $order->status = Order::STATUS_SHIPPED;
        $order->shipped_at ??= $shipment->shipped_at;
        $order->save();

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => $from,
            'to_status' => Order::STATUS_SHIPPED,
            'note' => "Envio registrado: {$shipment->carrier->name} · código {$shipment->tracking_code}.",
            'user_id' => auth()->id(),
        ]);

        Audit::log('shipment.created', $shipment, null, [
            'tracking_code' => $shipment->tracking_code,
            'carrier' => $shipment->carrier->name,
            'order' => $order->number,
        ]);

        Notification::make()
            ->title('Envio registrado')
            ->body("Pedido #{$order->number} enviado via {$shipment->carrier->name}. Código: {$shipment->tracking_code}")
            ->success()
            ->send();

        $this->refreshRecord();
    }
}
