<?php

namespace App\Support;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;
use Throwable;

/** Envía correos sin que un fallo del servidor de correo rompa la operación: el error queda en el log. */
class Notifier
{
    public function send(string $email, string $locale, Notification $notification): void
    {
        try {
            Notifications::route('mail', $email)->notify($notification->locale($locale));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
