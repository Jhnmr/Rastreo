<?php

namespace App\Notifications;

use App\Models\Claim;
use App\Support\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso al cliente de cada paso de su reclamo. */
class ClaimUpdated extends Notification
{
    public function __construct(public readonly Claim $claim) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $claim = $this->claim;
        $line = match ($claim->status) {
            'open' => __('Recibimos tu reclamo y lo estamos revisando. Te escribimos apenas tengamos una respuesta.'),
            'approved' => match ($claim->decision) {
                'refund' => __('Aprobamos tu reclamo: te reembolsaremos :amount.', ['amount' => trim($claim->currency.' '.number_format((float) $claim->refund_amount, 2))]),
                'replacement' => __('Aprobamos tu reclamo: te enviaremos el cambio.'),
                'return_pickup' => __('Aprobamos tu devolución: pasaremos a recogerla. Puedes seguir la recolección con el código :code.', ['code' => $claim->returnShipment?->tracking_code]),
                default => __('Aprobamos tu reclamo.'),
            },
            'rejected' => __('Revisamos tu reclamo y no pudimos aprobarlo.'),
            default => __('Tu reclamo quedó resuelto. ¡Gracias por tu paciencia!'),
        };

        $message = (new MailMessage)
            ->subject(__('Tu reclamo :code: :status', ['code' => $claim->code, 'status' => $claim->statusLabel()]))
            ->line($line);
        if ($claim->decision_note && $claim->status !== 'resolved') {
            $message->line($claim->decision_note);
        }

        return $message
            ->action(__('Ver mi reclamo'), route('tracking.claim', $claim->shipment->tracking_code))
            ->salutation(__('Saludos, :company', ['company' => app(Settings::class)->get('name')]));
    }
}
