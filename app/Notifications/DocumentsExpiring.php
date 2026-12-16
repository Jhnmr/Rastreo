<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Resumen para administradores: documentos de transportistas vencidos, por vencer o faltantes. */
class DocumentsExpiring extends Notification
{
    /** @param  list<array{name: string, label: string, state: string, date: ?string}>  $rows */
    public function __construct(public readonly array $rows) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(__('Documentos de transportistas por revisar'))
            ->line(__('Estos documentos vencieron, están por vencer o faltan:'));

        foreach ($this->rows as $row) {
            $mail->line('• '.$row['name'].' — '.$row['label'].': '.match ($row['state']) {
                'missing' => __('falta'),
                'expired' => __('venció el :date', ['date' => $row['date']]),
                default => __('vence el :date', ['date' => $row['date']]),
            });
        }

        return $mail->action(__('Ver el equipo'), route('panel.users.index'));
    }
}
