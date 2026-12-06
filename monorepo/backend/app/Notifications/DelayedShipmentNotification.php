<?php

namespace App\Notifications;

use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Alerta de entrega atrasada (equipe da loja + cliente).
 */
class DelayedShipmentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Shipment $shipment) {}

    /** @var list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->shipment->order;

        return (new MailMessage)
            ->subject("Entrega atrasada — pedido #{$order->number}")
            ->greeting('Atenção,')
            ->line("O pedido #{$order->number} não foi entregue na data prevista ({$this->shipment->estimated_delivery->format('d/m/Y')}).")
            ->line("Transportadora: {$this->shipment->carrier->name} · Rastreio: {$this->shipment->tracking_code}")
            ->line("Último status: {$this->shipment->status_label}")
            ->action('Ver envio no painel', rtrim(config('app.url'), '/').'/admin/shipments')
            ->line('Verifique a ocorrência junto à transportadora e mantenha o cliente informado.');
    }
}
