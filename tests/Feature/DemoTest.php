<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_creates_users_with_random_passwords_and_connects_the_store(): void
    {
        $this->artisan('rastreo:demo', ['--tienda' => 'http://host.docker.internal:8080'])->assertSuccessful();

        $this->assertSame(4, User::query()->count());
        $this->assertSame(7, Shipment::query()->count());
        $this->assertFalse(Hash::check('password', User::query()->where('email', 'admin@rastreo.test')->value('password')));

        $store = Store::query()->sole();
        $this->assertSame('http://host.docker.internal:8080/webhooks/rastreo', $store->webhook_url);
        $env = File::get(storage_path('app/private/conexion-tienda.env'));
        preg_match('/^RASTREO_TOKEN=(rst_\w+)$/m', $env, $match);
        $this->assertTrue(Store::findByToken($match[1])?->is($store));

        // Correrlo otra vez no duplica nada y conserva contraseñas y token.
        $hash = User::query()->where('email', 'admin@rastreo.test')->value('password');
        $this->artisan('rastreo:demo')->assertSuccessful();
        $this->assertSame(4, User::query()->count());
        $this->assertSame(7, Shipment::query()->count());
        $this->assertSame($hash, User::query()->where('email', 'admin@rastreo.test')->value('password'));
        $this->assertTrue(Store::findByToken($match[1])?->is($store));

        // Con --nuevas-contrasenas cambian las dos cosas.
        $this->artisan('rastreo:demo', ['--nuevas-contrasenas' => true])->assertSuccessful();
        $this->assertNotSame($hash, User::query()->where('email', 'admin@rastreo.test')->value('password'));
        $this->assertNull(Store::findByToken($match[1]));
    }

    public function test_demo_refuses_outside_local(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('rastreo:demo')->assertFailed();
        $this->assertSame(0, User::query()->count());
    }

    public function test_public_demo_runs_outside_local_with_a_fixed_sample_shipment(): void
    {
        $this->app['env'] = 'production';
        config(['rastreo.demo.public' => true]);

        $this->artisan('rastreo:demo')->assertSuccessful();

        $shipment = Shipment::query()->where('tracking_code', 'TRK-MUESTRA2')->sole();
        $this->assertSame('on_the_way', $shipment->status);

        // La página pública del envío de muestra carga y no muestra datos personales.
        $this->get('/seguimiento/TRK-MUESTRA2')->assertOk()->assertDontSee($shipment->customer_phone)->assertDontSee($shipment->address);
    }
}
