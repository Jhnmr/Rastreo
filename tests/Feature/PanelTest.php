<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\Store;
use App\Models\User;
use App\Notifications\DeliveryAssigned;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Panel: entrar, roles, envíos a mano, asignación, equipo, tiendas y ajustes. */
class PanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_login_and_inactive_accounts(): void
    {
        $user = User::factory()->dispatcher()->create(['email' => 'ana@example.test', 'password' => 'clave-larga-123']);
        $this->get('/panel')->assertRedirect(route('login'));
        $this->post('/entrar', ['email' => 'ana@example.test', 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->post('/entrar', ['email' => 'ana@example.test', 'password' => 'clave-larga-123'])->assertRedirect(route('panel.home'));
        $this->get('/panel')->assertRedirect(route('panel.shipments.index'));

        // Si lo desactivan, la sesión abierta se cierra.
        $user->update(['active' => false]);
        $this->app['auth']->forgetGuards();
        $this->get('/panel/envios')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post('/entrar', ['email' => 'ana@example.test', 'password' => 'clave-larga-123'])->assertSessionHasErrors('email');
    }

    public function test_roles_see_only_their_sections(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $this->actingAs($dispatcher);
        $this->get('/panel/envios')->assertOk();
        $this->get('/panel/equipo')->assertForbidden();
        $this->get('/panel/tiendas')->assertForbidden();
        $this->get('/panel/ajustes')->assertForbidden();
        $this->get('/panel/entregas')->assertForbidden();

        $this->actingAs($this->admin);
        foreach (['/panel/envios', '/panel/envios/nuevo', '/panel/equipo', '/panel/equipo/nuevo', '/panel/tiendas', '/panel/tiendas/nueva', '/panel/ajustes', '/panel/actividad'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_dispatcher_creates_assigns_and_cancels_a_shipment(): void
    {
        $courier = User::factory()->courier()->create(['name' => 'Carlos']);
        $this->actingAs(User::factory()->dispatcher()->create());

        $this->post('/panel/envios', ['customer_name' => 'Luis', 'address' => ''])->assertSessionHasErrors('address');
        $this->post('/panel/envios', [
            'customer_name' => 'Luis Pérez', 'customer_phone' => '+506 7000 0000', 'address' => 'Barrio Escalante, casa 12',
            'city' => 'San José', 'items_text' => "2 x Camisa\nPantalón", 'cod_amount' => '12000', 'currency' => 'crc',
        ])->assertRedirect();

        $shipment = Shipment::query()->sole();
        $this->assertSame([['name' => 'Camisa', 'quantity' => 2], ['name' => 'Pantalón', 'quantity' => 1]], $shipment->items);
        $this->assertSame('CRC', $shipment->currency);
        $this->assertSame('received', $shipment->status);

        $payload = $shipment->only(['customer_name', 'address', 'city', 'cod_amount', 'currency']);
        $this->put(route('panel.shipments.update', $shipment), $payload + ['courier_id' => $courier->id, 'delivery_date' => '2027-01-05'])->assertRedirect();
        $shipment->refresh();
        $this->assertSame('assigned', $shipment->status);
        $this->assertSame($courier->id, $shipment->courier_id);
        $this->assertSame('2027-01-05', $shipment->delivery_date->toDateString());
        Notification::assertSentTo(new AnonymousNotifiable, DeliveryAssigned::class);

        $this->get(route('panel.shipments.index'))->assertSee($shipment->tracking_code)->assertSee('Carlos');
        $this->get(route('panel.shipments.index', ['q' => 'luis']))->assertSee($shipment->tracking_code);
        $this->get(route('panel.shipments.index', ['estado' => 'delivered']))->assertDontSee($shipment->tracking_code);

        // Quitar el transportista antes de salir lo regresa a "recibido".
        $this->put(route('panel.shipments.update', $shipment), $payload + ['courier_id' => ''])->assertRedirect();
        $this->assertSame('received', $shipment->fresh()->status);

        $this->put(route('panel.shipments.status', $shipment), ['status' => 'cancelled'])->assertSessionHasErrors('note');
        $this->put(route('panel.shipments.status', $shipment), ['status' => 'cancelled', 'note' => 'Sin stock'])->assertRedirect();
        $this->assertSame('cancelled', $shipment->fresh()->status);
    }

    public function test_admin_manages_the_team_with_one_time_passwords(): void
    {
        $this->actingAs($this->admin);
        $response = $this->post('/panel/equipo', ['name' => 'Carlos Ruiz', 'email' => 'carlos@example.test', 'role' => 'courier']);
        $user = User::query()->where('email', 'carlos@example.test')->sole();
        $response->assertRedirect(route('panel.users.edit', $user))->assertSessionHas('password');
        $password = session('password');
        $this->assertTrue(password_verify($password, $user->password));
        $this->get(route('panel.users.edit', $user))->assertSee($password);
        $this->get(route('panel.users.edit', $user))->assertDontSee($password);

        $this->put(route('panel.users.update', $this->admin), ['name' => 'Yo', 'email' => $this->admin->email, 'role' => 'courier', 'active' => '1'])
            ->assertSessionHasErrors('role');

        // No se desactiva a un transportista con paquetes en la calle.
        $shipment = Shipment::factory()->create(['status' => 'on_the_way', 'courier_id' => $user->id]);
        $this->put(route('panel.users.update', $user), ['name' => 'Carlos Ruiz', 'email' => $user->email, 'role' => 'courier'])
            ->assertSessionHasErrors('active');
        $shipment->update(['status' => 'delivered']);
        $this->put(route('panel.users.update', $user), ['name' => 'Carlos Ruiz', 'email' => $user->email, 'role' => 'courier'])
            ->assertRedirect(route('panel.users.index'));
        $this->assertFalse($user->fresh()->active);
    }

    public function test_admin_connects_a_store_and_sees_the_token_once(): void
    {
        $this->actingAs($this->admin);
        $this->post('/panel/tiendas', ['name' => 'Mi Tienda', 'webhook_url' => 'no-es-url'])->assertSessionHasErrors('webhook_url');
        $response = $this->post('/panel/tiendas', ['name' => 'Mi Tienda', 'webhook_url' => 'https://tienda.test/api/rastreo', 'notify_customers' => '0', 'active' => '1']);
        $store = Store::query()->sole();
        $token = session('token');
        $response->assertRedirect(route('panel.stores.edit', $store));
        $this->assertStringStartsWith('rst_', $token);
        $this->assertSame($store->id, Store::findByToken($token)?->id);
        $this->assertFalse($store->notify_customers);
        $this->assertNotSame($token, $store->token_hash);

        $this->post(route('panel.stores.token', $store));
        $this->assertNull(Store::findByToken($token));
        $this->assertNotNull(Store::findByToken(session('token')));
    }

    public function test_admin_updates_settings(): void
    {
        $this->actingAs($this->admin);
        $this->put('/panel/ajustes', ['name' => 'Envíos Daniel', 'photo_required' => 'always', 'signature_required' => 'never', 'max_attempts' => 9])
            ->assertSessionHasErrors('max_attempts');
        $this->put('/panel/ajustes', ['name' => 'Envíos Daniel', 'whatsapp' => '+506 8888 0000', 'photo_required' => 'cod', 'signature_required' => 'never', 'max_attempts' => 2,
            'assignment_mode' => 'auto', 'require_documents' => '0', 'warn_days' => 15, 'location_interval' => 60, 'location_keep_days' => 10,
            'pay_currency' => 'crc', 'per_delivery' => 1800, 'per_failed' => 400, 'per_km' => 90, 'size_medium' => 250, 'size_large' => 700,
            'claim_window' => 10, 'claim_auto_max' => 5000, 'claim_auto_returns' => '1', 'warehouse_address' => 'Bodega central'])
            ->assertRedirect(route('panel.settings.edit'));

        $this->assertSame('cod', app(Settings::class)->get('delivery.photo_required'));
        $this->assertSame('auto', app(Settings::class)->get('assignment.mode'));
        $this->assertFalse(app(Settings::class)->get('assignment.require_documents'));
        $this->assertSame(60, app(Settings::class)->get('locations.interval'));
        $this->assertSame('CRC', app(Settings::class)->get('pay.currency'));
        $this->assertEquals(700, app(Settings::class)->get('pay.size_bonus.large'));
        $this->get('/seguimiento')->assertSee('Envíos Daniel')->assertSee('https://wa.me/50688880000', false);
    }

    public function test_create_admin_command_prints_a_random_password(): void
    {
        $this->artisan('rastreo:create-admin', ['email' => 'jefe@example.test', '--name' => 'Jefe'])
            ->expectsOutputToContain('Contraseña')
            ->assertSuccessful();
        $this->assertTrue(User::query()->where('email', 'jefe@example.test')->sole()->isAdmin());
        $this->artisan('rastreo:create-admin', ['email' => 'jefe@example.test'])->assertFailed();
    }
}
