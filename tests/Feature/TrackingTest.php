<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Página pública de seguimiento. */
class TrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipments_get_an_unguessable_code_and_a_private_public_page(): void
    {
        Notification::fake();
        $shipment = Shipment::factory()->create();
        $this->assertMatchesRegularExpression('/^TRK-[2-9A-HJKMNP-Z]{8}$/', $shipment->tracking_code);

        $this->get('/')->assertRedirect('/seguimiento');
        $this->get('/seguimiento')->assertOk()->assertSee('Rastrear mi pedido');
        $this->get('/seguimiento?codigo='.strtolower(str_replace('-', ' ', $shipment->tracking_code)))
            ->assertRedirect(route('tracking.show', $shipment->tracking_code));
        $this->get('/seguimiento?codigo=TRK-NOEXISTE')->assertOk()->assertSee('No encontramos ese código');
        $this->get('/seguimiento/'.strtolower($shipment->tracking_code))->assertRedirect(route('tracking.show', $shipment->tracking_code));

        $courier = User::factory()->courier()->create(['name' => 'Carlos Ruiz']);
        app(ShipmentStatusService::class)->assign($shipment, $courier);
        app(ShipmentStatusService::class)->change($shipment, 'on_the_way', null, $courier);

        $this->get(route('tracking.show', $shipment->tracking_code))->assertOk()
            ->assertSee('¡Tu pedido va en camino!')
            ->assertSee('Carlos lleva tu pedido hacia Escazú.')
            ->assertSeeInOrder(['Recibido', 'Asignado', 'En camino', 'Entregado'])
            ->assertDontSee('Calle Secreta')
            ->assertDontSee('8888 1234')
            ->assertDontSee($shipment->customer_email)
            ->assertDontSee('Camisa')
            ->assertDontSee('Ruiz');
    }

    public function test_page_uses_the_customer_language(): void
    {
        $shipment = Shipment::factory()->create(['locale' => 'en']);
        $this->get(route('tracking.show', $shipment->tracking_code))->assertOk()->assertSee('We received your order')->assertSee('Tracking code');
    }

    public function test_cancelled_shipment_shows_a_short_timeline(): void
    {
        Notification::fake();
        $shipment = Shipment::factory()->create();
        $shipment->events()->create(['status' => 'received']);
        app(ShipmentStatusService::class)->change($shipment, 'cancelled', 'El cliente cambió de idea');

        $this->get(route('tracking.show', $shipment->tracking_code))->assertOk()
            ->assertSee('Este envío fue cancelado')
            ->assertSee('El cliente cambió de idea')
            ->assertDontSee('En camino');
    }
}
