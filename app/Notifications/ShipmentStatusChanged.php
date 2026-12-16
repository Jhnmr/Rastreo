<?php

namespace App\Notifications;

use App\Models\Shipment;
use App\Support\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso al cliente: su pedido salió, no se pudo entregar, regresó o fue entregado. */
class ShipmentStatusChanged extends Notification
{
    public function __construct(public readonly Shipment $shipment, public readonly ?string $note = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $shipment = $this->shipment;
        $line = match ($shipment->status) {
            'on_the_way' => __('Tu pedido va en camino.'),
            'failed' => $shipment->delivery_date
                ? __('Intentamos entregar tu pedido pero no fue posible. Lo intentaremos de nuevo el :date.', ['date' => $shipment->delivery_date->translatedFormat('l j \\d\\e F')])
                : __('Intentamos entregar tu pedido pero no fue posible. Te contactaremos para coordinar otro intento.'),
            'returned' => __('Tu pedido regresó a la bodega porque no pudimos entregarlo. Escríbenos para coordinar una nueva entrega.'),
            'delivered' => __('Tu pedido fue entregado. ¡Gracias!'),
            'cancelled' => __('El envío de tu pedido fue cancelado. Si tienes dudas, contáctanos.'),
            default => __('Tu pedido cambió de estado: :status', ['status' => $shipment->statusLabel()]),
        };

        $message = (new MailMessage)
            ->subject(__('Tu pedido :code: :status', ['code' => $shipment->tracking_code, 'status' => $shipment->statusLabel()]))
            ->greeting(__('Hola, :name', ['name' => $shipment->customer_name]))
            ->line($line);
        if ($this->note) {
            $message->line($this->note);
        }

        return $message
            ->action($shipment->status === 'delivered' ? __('Calificar mi entrega') : __('Ver dónde va'), $shipment->trackingUrl())
            ->salutation(__('Saludos, :company', ['company' => app(Settings::class)->get('name')]));
    }
}
