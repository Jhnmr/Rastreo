<?php

namespace App\Notifications;

use App\Models\Shipment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso para el transportista: le asignaron un envío. */
class DeliveryAssigned extends Notification
{
    public function __construct(public readonly Shipment $shipment) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Nueva entrega asignada').' '.$this->shipment->tracking_code)
            ->line(__('Te asignaron una entrega para :name.', ['name' => $this->shipment->customer_name]))
            ->line(trim($this->shipment->address.', '.$this->shipment->city, ' ,'))
            ->action(__('Ver mis entregas'), route('panel.deliveries.show', $this->shipment));
    }
}
