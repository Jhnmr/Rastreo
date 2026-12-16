<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\DocumentsExpiring;
use App\Services\CourierCompliance;
use App\Support\Notifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('rastreo:document-alerts')]
#[Description('Avisa por correo a los administradores de documentos de transportistas vencidos, por vencer o faltantes')]
class DocumentAlerts extends Command
{
    public function handle(CourierCompliance $compliance, Notifier $notifier): int
    {
        $rows = [];
        User::query()->couriers()->with(['courierProfile', 'documents'])->orderBy('name')->get()
            ->each(function (User $courier) use ($compliance, &$rows) {
                foreach ($compliance->problems($courier) as $problem) {
                    $rows[] = [
                        'name' => $courier->name,
                        'label' => $problem['label'],
                        'state' => $problem['state'],
                        'date' => $problem['expires_on']?->format('d/m/Y'),
                    ];
                }
            });

        if ($rows === []) {
            $this->info('Todos los documentos están al día.');

            return self::SUCCESS;
        }

        $admins = User::query()->where('role', User::ROLE_ADMIN)->where('active', true)->get();
        foreach ($admins as $admin) {
            $notifier->send($admin->email, $admin->locale ?: (string) config('app.locale'), new DocumentsExpiring($rows));
        }
        $this->info(count($rows).' avisos enviados a '.$admins->count().' administradores.');

        return self::SUCCESS;
    }
}
