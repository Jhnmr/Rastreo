<?php

namespace App\Console\Commands;

use App\Models\CourierDocument;
use App\Models\Shipment;
use App\Models\Store;
use App\Models\User;
use App\Models\Zone;
use App\Services\ShipmentStatusService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Prepara Rastreo para probarlo en tu computadora: zonas, un usuario por rol, transportistas con su ficha,
 * envíos de ejemplo y la tienda local conectada. Las contraseñas y el token de la tienda se crean al azar la
 * primera vez y se conservan en las siguientes (salvo con --nuevas-contrasenas); quedan en archivos privados
 * locales, fuera de git.
 * Se niega a funcionar fuera del entorno local para que nunca llegue a un servidor real, salvo en una demo pública
 * marcada con RASTREO_DEMO_PUBLIC=true, cuya base se borra en cada arranque.
 */
#[Signature('rastreo:demo
    {--tienda=http://host.docker.internal:8080 : Dirección de la tienda local, vista desde el contenedor de Rastreo}
    {--rastreo=http://host.docker.internal:8090 : Dirección de Rastreo, vista desde el contenedor de la tienda}
    {--nuevas-contrasenas : Generar contraseñas y token nuevos aunque ya existan}')]
#[Description('Carga datos y usuarios de prueba y conecta la tienda local (solo en entorno local)')]
class LoadDemo extends Command
{
    /** Correos de los usuarios de prueba: dominio .test, que no existe en internet. */
    public const USERS = [
        ['Admin de prueba', 'admin@rastreo.test', User::ROLE_ADMIN],
        ['Despacho de prueba', 'despacho@rastreo.test', User::ROLE_DISPATCHER],
        ['Transportista Moto', 'moto@rastreo.test', User::ROLE_COURIER],
        ['Transportista Carro', 'carro@rastreo.test', User::ROLE_COURIER],
    ];

    public const STORE_NAME = 'Tienda local (prueba)';

    public const CREDENTIALS_FILE = 'app/private/usuarios-de-prueba.txt';

    public const CONNECTION_FILE = 'app/private/conexion-tienda.env';

    public function handle(ShipmentStatusService $statuses): int
    {
        $public = (bool) config('rastreo.demo.public');
        if (! $public && ! app()->environment('local', 'testing')) {
            $this->error('rastreo:demo solo funciona con APP_ENV=local. No uses datos ni usuarios de prueba en un servidor real.');

            return self::FAILURE;
        }

        $zones = $this->zones();

        $fresh = (bool) $this->option('nuevas-contrasenas');
        $saved = $fresh ? [] : $this->savedPasswords(storage_path(self::CREDENTIALS_FILE));

        $credentials = [];
        $users = [];
        foreach (self::USERS as [$name, $email, $role]) {
            $user = User::query()->firstOrNew(['email' => $email]);
            $password = $saved[$email] ?? null;
            if (! $user->exists || $password === null || ! Hash::check($password, (string) $user->password)) {
                $password = Str::password(14, symbols: false);
                $user->forceFill(['password' => $password]);
            }
            $user->forceFill(['name' => $user->name ?: $name, 'role' => $role, 'active' => true, 'email_verified_at' => $user->email_verified_at ?? now(), 'phone' => $user->phone ?: '+506 8888 00'.count($users)])->save();
            $users[$email] = $user;
            $credentials[] = [__(User::ROLES[$role]), $email, $password];
        }

        $this->couriers($users['moto@rastreo.test'], 'motorcycle', $zones['Centro']);
        $this->couriers($users['carro@rastreo.test'], 'car', $zones['Norte']);

        // La tienda local: se conserva el token guardado mientras siga sirviendo; si no, uno nuevo.
        $store = Store::query()->firstOrNew(['name' => self::STORE_NAME]);
        $store->fill(['webhook_url' => rtrim((string) $this->option('tienda'), '/').'/webhooks/rastreo', 'notify_customers' => true, 'active' => true]);
        $token = $fresh ? null : $this->savedToken($store);
        if ($token === null) {
            $token = $store->issueToken();
        } else {
            $store->save();
        }
        $connection = implode("\n", [
            'RASTREO_URL='.rtrim((string) $this->option('rastreo'), '/').'/api/v1',
            'RASTREO_TOKEN='.$token,
            'RASTREO_WEBHOOK_SECRET='.$store->webhook_secret,
        ]);

        if (! Shipment::query()->exists()) {
            $this->components->task('Envíos de ejemplo', fn () => $this->shipments($statuses, $users['admin@rastreo.test'], $users['moto@rastreo.test'], $users['carro@rastreo.test']));
        }

        $this->newLine();
        $this->components->warn('Usuarios SOLO para probar en tu computadora (la contraseña se conserva; usa --nuevas-contrasenas para cambiarla):');
        $this->table(['Rol', 'Correo', 'Contraseña'], $credentials);
        $this->line('Para conectar la tienda, estas líneas van en el .env de la tienda (probar-local.sh lo hace solo si la encuentra):');
        $this->line($connection);

        File::ensureDirectoryExists(storage_path('app/private'));
        $file = storage_path(self::CREDENTIALS_FILE);
        File::put($file, 'Usuarios de prueba (solo local) · '.now()->format('Y-m-d H:i')."\n\n"
            .collect($credentials)->map(fn ($row) => implode('  ', $row))->implode("\n")."\n");
        chmod($file, 0600);
        $env = storage_path(self::CONNECTION_FILE);
        File::put($env, $connection."\n");
        chmod($env, 0600);
        $this->line('También quedaron guardadas en storage/app/private/usuarios-de-prueba.txt y conexion-tienda.env');
        if ($public) {
            $this->components->warn('Demo pública: las contraseñas cambian en cada arranque y solo se ven en este registro.');
            $this->line('Envío de muestra: '.route('tracking.show', config('rastreo.demo.tracking_code')));
        }

        return self::SUCCESS;
    }

    /**
     * Contraseñas guardadas en la ejecución anterior, por correo.
     *
     * @return array<string, string>
     */
    private function savedPasswords(string $file): array
    {
        if (! File::exists($file)) {
            return [];
        }

        $passwords = [];
        foreach (preg_split('/\R/', File::get($file)) as $line) {
            $parts = preg_split('/\s{2,}/', trim($line));
            if (count($parts) === 3 && filter_var($parts[1], FILTER_VALIDATE_EMAIL)) {
                $passwords[strtolower($parts[1])] = $parts[2];
            }
        }

        return $passwords;
    }

    /** El token guardado, si todavía es el de esta tienda. */
    private function savedToken(Store $store): ?string
    {
        $file = storage_path(self::CONNECTION_FILE);
        if (! $store->exists || ! File::exists($file) || ! preg_match('/^RASTREO_TOKEN=(\S+)$/m', File::get($file), $match)) {
            return null;
        }

        return Store::findByToken($match[1])?->is($store) ? $match[1] : null;
    }

    /** @return array<string, Zone> */
    private function zones(): array
    {
        $zones = [];
        foreach ([
            'Centro' => ['#0d6efd', 0, ['San José', 'Escazú', 'Santa Ana', 'Curridabat', 'Managua']],
            'Norte' => ['#198754', 500, ['Heredia', 'Alajuela', 'Santo Domingo', 'Tibás']],
            'Este' => ['#fd7e14', 800, ['Cartago', 'Tres Ríos', 'Paraíso']],
        ] as $name => [$color, $bonus, $places]) {
            $zones[$name] = Zone::query()->firstOrCreate(['name' => $name], ['color' => $color, 'delivery_bonus' => $bonus, 'places' => $places, 'active' => true]);
        }

        return $zones;
    }

    private function couriers(User $courier, string $vehicle, Zone $zone): void
    {
        $courier->courierProfile()->updateOrCreate([], [
            'vehicle_type' => $vehicle,
            'vehicle_plate' => $vehicle === 'car' ? 'BCD-123' : 'MOT-456',
            'license_category' => $vehicle === 'car' ? 'B1' : 'A2',
            'daily_capacity' => $vehicle === 'car' ? 25 : 15,
            'hired_on' => now()->subYear()->toDateString(),
            'national_id' => '1-0000-000'.($vehicle === 'car' ? '1' : '2'),
        ]);
        $courier->zones()->syncWithoutDetaching([$zone->id]);

        // Un documento por vencer, para ver los avisos del panel.
        foreach (['license' => 200, 'marchamo' => 300, 'rtv' => 120, 'insurance' => 10] as $type => $days) {
            CourierDocument::query()->firstOrCreate(
                ['user_id' => $courier->id, 'type' => $type],
                ['number' => strtoupper(Str::random(8)), 'expires_on' => now()->addDays($days)->toDateString(), 'notes' => 'Documento de prueba'],
            );
        }
    }

    /** Envíos sin tienda (creados a mano) en distintos estados, para ver el panel y el seguimiento con datos. */
    private function shipments(ShipmentStatusService $statuses, User $admin, User $moto, User $carro): bool
    {
        $samples = [
            ['Ana López', 'San José', 'small', null, null],
            ['Carlos Ruiz', 'Escazú', 'medium', 'moto', 'on_the_way'],
            ['María Gómez', 'Santa Ana', 'small', 'moto', 'assigned'],
            ['José Martínez', 'Heredia', 'large', 'carro', 'assigned'],
            ['Lucía Herrera', 'Alajuela', 'medium', 'carro', 'delivered'],
            ['Pedro Castillo', 'Cartago', 'small', null, null],
            ['Sofía Vargas', 'Curridabat', 'small', 'moto', 'failed'],
        ];

        foreach ($samples as $i => [$name, $city, $size, $who, $status]) {
            $shipment = Shipment::query()->create([
                'customer_name' => $name,
                'customer_phone' => '+506 8888 10'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'customer_email' => 'cliente'.$i.'@ejemplo.test',
                'address' => 'Dirección de prueba '.($i + 1),
                'city' => $city,
                'region' => $city,
                'package_size' => $size,
                'items' => [['name' => 'Producto de prueba', 'quantity' => $i % 3 + 1]],
                'cod_amount' => $i % 2 ? 12500 : null,
                'currency' => $i % 2 ? 'CRC' : null,
                'delivery_date' => now()->toDateString(),
            ] + ($status === 'on_the_way' && config('rastreo.demo.public') ? ['tracking_code' => config('rastreo.demo.tracking_code')] : []));
            $shipment->events()->create(['status' => 'received', 'user_id' => $admin->id]);

            if ($who === null) {
                continue;
            }
            $statuses->assign($shipment, $who === 'moto' ? $moto : $carro, $admin);
            if (in_array($status, ['on_the_way', 'failed'], true)) {
                $statuses->change($shipment->refresh(), 'on_the_way', null, $admin);
            }
            if ($status === 'failed') {
                $statuses->change($shipment->refresh(), 'failed', 'Nadie en casa (prueba)', $admin, ['attempts' => 1]);
            }
            if ($status === 'delivered') {
                $statuses->change($shipment->refresh(), 'delivered', 'Entregado (prueba)', $admin);
            }
        }

        return true;
    }
}
