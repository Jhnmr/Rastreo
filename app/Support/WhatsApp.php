<?php

namespace App\Support;

use App\Models\Shipment;
use Illuminate\Support\Str;

/**
 * Enlaces de WhatsApp con el mensaje ya escrito (wa.me): abren la app en el celular o WhatsApp Web,
 * sin API ni costo.
 */
class WhatsApp
{
    public function __construct(private readonly Settings $settings) {}

    /** Enlace para escribirle a la empresa (botón "Preguntar por WhatsApp"). */
    public function link(string $message): ?string
    {
        return self::chat((string) $this->settings->get('whatsapp'), $message);
    }

    /** Enlace para escribirle a un número. Si no trae código de país, WhatsApp puede no encontrarlo. */
    public static function chat(?string $phone, string $message = ''): ?string
    {
        $digits = (string) preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) < 6) {
            return null;
        }

        return 'https://wa.me/'.ltrim($digits, '0').($message !== '' ? '?text='.rawurlencode($message) : '');
    }

    /**
     * Mensajes listos para que el transportista avise al cliente, con el enlace de seguimiento.
     *
     * @return array<string, string> texto del botón => enlace de WhatsApp
     */
    public static function courierMessages(Shipment $shipment, string $courierName, string $company): array
    {
        $replace = [
            'name' => Str::of($shipment->customer_name)->before(' ')->toString(),
            'courier' => Str::of($courierName)->before(' ')->toString(),
            'company' => $company,
            'link' => $shipment->trackingUrl(),
        ];
        $messages = [
            __('Voy en camino') => __('Hola :name, soy :courier de :company. Ya voy en camino con tu pedido. Puedes seguirlo aquí: :link', $replace),
            __('Llego en 10 minutos') => __('Hola :name, soy :courier de :company. Llego en unos 10 minutos con tu pedido.', $replace),
            __('Estoy afuera') => __('Hola :name, soy :courier de :company. Ya estoy afuera con tu pedido.', $replace),
            __('No te encontré') => __('Hola :name, soy :courier de :company. Pasé a entregar tu pedido y no te encontré. ¿Cuándo te queda bien que vuelva? Seguimiento: :link', $replace),
        ];

        return array_filter(array_map(fn (string $message) => self::chat($shipment->customer_phone, $message), $messages));
    }
}
