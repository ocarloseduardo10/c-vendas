<?php

namespace App\Notifications;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifica o cliente sobre uma atualização de rastreamento.
 * Enfileirada (ShouldQueue) para não travar o webhook.
 */
class TrackingUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Shipment $shipment,
        public TrackingEvent $event,
    ) {}

    /** @var list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->shipment->order;
        $estimated = $this->shipment->estimated_delivery?->format('d/m/Y');

        return (new MailMessage)
            ->subject("Seu pedido #{$order->number} teve uma atualização")
            ->greeting("Olá, {$notifiable->name}!")
            ->line($this->event->description)
            ->lineIf($this->event->location, "Local: {$this->event->location}")
            ->line("Status atual: {$this->shipment->status_label}")
            ->lineIf($estimated, "Previsão de entrega: {$estimated}")
            ->line("Código de rastreamento: {$this->shipment->tracking_code} ({$this->shipment->carrier->name})")
            ->action('Acompanhar pedido', rtrim(config('app.frontend_url', config('app.url')), '/').'/rastreamento?codigo='.$this->shipment->tracking_code)
            ->line('Obrigado por comprar na C-Vendas!');
    }
}
