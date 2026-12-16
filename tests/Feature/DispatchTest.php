<?php

namespace Tests\Feature;

use App\Models\CourierLocation;
use App\Models\Shipment;
use App\Models\Store;
use App\Models\User;
use App\Models\Zone;
use App\Services\ShipmentStatusService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Zonas, asignación automática, ruta del día, ubicación y mapa. */
class DispatchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Http::fake();
        $this->admin = User::factory()->admin()->create();
    }

    /** Transportista en moto con todos sus documentos al día. */
    private function courier(string $name, array $zones = []): User
    {
        $courier = User::factory()->courier()->create(['name' => $name]);
        foreach (['license', 'marchamo', 'rtv', 'insurance'] as $type) {
            $courier->documents()->create(['type' => $type, 'expires_on' => now()->addYear()->toDateString()]);
        }
        $courier->zones()->sync(collect($zones)->pluck('id'));

        return $courier;
    }

    private function assign(Shipment $shipment, User $courier): Shipment
    {
        app(ShipmentStatusService::class)->assign($shipment, $courier);

        return $shipment->fresh();
    }

    public function test_zones_are_found_by_city_or_region(): void
    {
        $west = Zone::query()->create(['name' => 'Oeste', 'places' => ['Escazu', 'Santa Ana']]);
        $heredia = Zone::query()->create(['name' => 'Heredia', 'places' => ['Heredia']]);

        $this->assertSame($west->id, Shipment::factory()->create(['city' => 'ESCAZÚ ', 'region' => 'San José'])->zone_id);
        $this->assertSame($heredia->id, Shipment::factory()->create(['city' => 'Barva', 'region' => 'Heredia'])->zone_id);
        $this->assertNull(Shipment::factory()->create(['city' => 'Liberia', 'region' => 'Guanacaste'])->zone_id);

        // Al crear la zona de Guanacaste, el envío pendiente cae en ella.
        $this->actingAs($this->admin)->post(route('panel.zones.store'), [
            'name' => 'Guanacaste', 'color' => '#FF8800', 'places_text' => "Liberia\nNicoya, Santa Cruz", 'active' => '1',
        ])->assertRedirect(route('panel.zones.index'));
        $zone = Zone::query()->where('name', 'Guanacaste')->sole();
        $this->assertSame(['Liberia', 'Nicoya', 'Santa Cruz'], $zone->places);
        $this->assertSame('#ff8800', $zone->color);
        $this->assertSame(0, Shipment::query()->whereNull('zone_id')->count());
        $this->get(route('panel.zones.index'))->assertOk()->assertSee('Guanacaste');
    }

    public function test_auto_assignment_balances_by_zone_documents_and_capacity(): void
    {
        $west = Zone::query()->create(['name' => 'Oeste', 'places' => ['Escazú']]);
        $ana = $this->courier('Ana', [$west]);
        $beto = $this->courier('Beto', [$west]);
        $lejos = $this->courier('Lejos', [Zone::query()->create(['name' => 'Norte', 'places' => ['Heredia']])]);
        $sinPapeles = User::factory()->courier()->create(['name' => 'Sin papeles']);
        app(Settings::class)->set('assignment.mode', 'auto');

        // Llegan por la API: se reparten parejo entre Ana y Beto, nunca a Lejos ni a quien no tiene documentos.
        $store = new Store(['name' => 'Tienda', 'active' => true, 'notify_customers' => false]);
        $token = $store->issueToken();
        foreach (range(1, 4) as $number) {
            $this->withToken($token)->postJson('/api/v1/shipments', [
                'external_reference' => "PED-{$number}", 'customer' => ['name' => 'Cliente'], 'address' => ['line' => 'Casa', 'city' => 'Escazú'],
            ])->assertCreated()->assertJsonPath('zone', 'Oeste')->assertJsonPath('status', 'assigned');
        }
        $this->assertSame(2, $ana->shipments()->count());
        $this->assertSame(2, $beto->shipments()->count());
        $this->assertSame(0, $lejos->shipments()->count() + $sinPapeles->shipments()->count());

        // Con la capacidad llena, a Ana no le toca más.
        $ana->courierProfile()->create(['daily_capacity' => 2]);
        $shipment = Shipment::factory()->create(['city' => 'Escazú']);
        $this->actingAs($this->admin)->post(route('panel.shipments.auto-assign'))->assertRedirect();
        $this->assertSame($beto->id, $shipment->fresh()->courier_id);

        // Sin nadie disponible en su zona, queda esperando.
        $orphan = Shipment::factory()->create(['city' => 'Limón', 'region' => 'Limón']);
        $this->post(route('panel.shipments.auto-assign'))->assertSessionHas('status', fn ($message) => str_contains($message, 'sin asignar'));
        $this->assertNull($orphan->fresh()->courier_id);

        // Si se apaga la regla de documentos, quien no los tiene también puede recibir.
        app(Settings::class)->set('assignment.require_documents', false);
        $this->post(route('panel.shipments.auto-assign'));
        $this->assertSame($sinPapeles->id, $orphan->fresh()->courier_id);
    }

    public function test_manual_mode_and_bulk_assignment(): void
    {
        $carlos = $this->courier('Carlos');
        $shipments = Shipment::factory()->count(3)->create();
        $this->assertSame(0, Shipment::query()->whereNotNull('courier_id')->count());

        $dispatcher = User::factory()->dispatcher()->create();
        $this->actingAs($dispatcher);
        $this->get(route('panel.shipments.index'))->assertOk()->assertSee('Asignar automáticamente');
        $this->post(route('panel.shipments.bulk-assign'), ['courier' => $carlos->id])->assertSessionHasErrors('shipments');
        $this->post(route('panel.shipments.bulk-assign'), ['courier' => $carlos->id, 'shipments' => $shipments->take(2)->modelKeys()])
            ->assertSessionHas('status', '2 envíos asignados.');
        $this->assertSame(2, $carlos->shipments()->where('status', 'assigned')->count());

        $this->post(route('panel.shipments.bulk-assign'), ['courier' => 'auto', 'shipments' => [$shipments->last()->id]]);
        $this->assertSame($carlos->id, $shipments->last()->fresh()->courier_id);
    }

    public function test_route_of_the_day_order_and_start(): void
    {
        $courier = $this->courier('Carlos');
        $first = $this->assign(Shipment::factory()->create(['customer_name' => 'Primera', 'address' => 'Calle 1', 'cod_amount' => 5000, 'currency' => 'CRC']), $courier);
        $second = $this->assign(Shipment::factory()->create(['customer_name' => 'Segunda', 'address' => 'Calle 2']), $courier);
        $later = $this->assign(Shipment::factory()->create(['customer_name' => 'Mañana', 'delivery_date' => now('America/Managua')->addDays(2)->toDateString()]), $courier);

        $this->actingAs($courier);
        $this->get(route('panel.deliveries.index'))->assertOk()
            ->assertSeeInOrder(['Primera', 'Segunda', 'Próximos días', 'Mañana'])
            ->assertSee('CRC 5,000.00')
            ->assertSee('https://www.google.com/maps/dir/?api=1&amp;destination=Calle%202', false);

        $this->post(route('panel.deliveries.move', $second), ['direction' => 'up'])->assertRedirect();
        $this->get(route('panel.deliveries.index'))->assertSeeInOrder(['Segunda', 'Primera']);
        $this->assertSame(1, $second->fresh()->route_position);

        // Otro transportista no puede mover paradas ajenas.
        $this->actingAs($this->courier('Otro'))->post(route('panel.deliveries.move', $first), ['direction' => 'up'])->assertNotFound();

        // Salir a ruta: lo de hoy pasa a "en camino"; lo de los próximos días no.
        $this->actingAs($courier)->post(route('panel.deliveries.start'))->assertSessionHas('status');
        $this->assertSame('on_the_way', $first->fresh()->status);
        $this->assertSame('on_the_way', $second->fresh()->status);
        $this->assertSame('assigned', $later->fresh()->status);

        // El despachador ve y ordena la misma ruta.
        $this->actingAs(User::factory()->dispatcher()->create());
        $this->get(route('panel.dispatch.route', $courier))->assertOk()->assertSeeInOrder(['Segunda', 'Primera']);
        $this->post(route('panel.dispatch.move', $first), ['direction' => 'up'])->assertRedirect(route('panel.dispatch.route', $courier).'#parada-'.$first->tracking_code);
        $this->assertSame(1, $first->fresh()->route_position);
    }

    public function test_location_is_only_saved_while_packages_are_out(): void
    {
        $courier = $this->courier('Carlos');
        $shipment = $this->assign(Shipment::factory()->create(), $courier);
        $this->actingAs($courier);
        $point = ['latitude' => 9.93, 'longitude' => -84.08, 'accuracy' => 12.4];

        // Asignado pero sin salir: no se guarda nada ni se muestra el aviso.
        $this->postJson(route('panel.location'), $point)->assertOk()->assertJson(['saved' => false, 'tracking' => false]);
        $this->get(route('panel.deliveries.index'))->assertDontSee('data-location-ping', false);

        app(ShipmentStatusService::class)->change($shipment, 'on_the_way');
        $this->get(route('panel.deliveries.index'))->assertSee('data-location-ping', false);
        $this->postJson(route('panel.location'), $point)->assertOk()->assertJson(['saved' => true]);
        // Demasiado pronto: se ignora.
        $this->postJson(route('panel.location'), $point)->assertJson(['saved' => false]);
        $this->travel(50)->seconds();
        $this->postJson(route('panel.location'), ['latitude' => 9.94, 'longitude' => -84.07])->assertJson(['saved' => true]);
        $this->postJson(route('panel.location'), ['latitude' => 120, 'longitude' => 0])->assertUnprocessable();

        $this->assertSame(2, CourierLocation::query()->count());
        $this->assertEqualsWithDelta(9.94, $courier->fresh()->courierProfile->last_latitude, 0.0001);

        // El mapa del despachador muestra su última ubicación y su recorrido.
        $this->actingAs(User::factory()->dispatcher()->create());
        $this->get(route('panel.dispatch.index'))->assertOk()->assertSee('Carlos')->assertSee('dispatch-map', false);
        $this->get(route('panel.dispatch.index', ['transportista' => $courier->id]))->assertOk()->assertSee('[[9.93,-84.08],[9.94,-84.07]]', false);

        // Los transportistas no ven el mapa; los puntos viejos se borran.
        $this->actingAs($courier)->get(route('panel.dispatch.index'))->assertForbidden();
        $this->travel(31)->days();
        $this->artisan('rastreo:prune-locations')->assertSuccessful();
        $this->assertSame(0, CourierLocation::query()->count());
    }
}
