<?php

namespace Tests\Feature;

use App\Models\DeliveryAttempt;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\ShipmentStatusChanged;
use App\Services\ShipmentStatusService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Lo que hace el transportista: salir, entregar con prueba o registrar un intento fallido. */
class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    private User $courier;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
        $this->courier = User::factory()->courier()->create(['name' => 'Carlos Ruiz']);
    }

    private function assigned(array $attributes = []): Shipment
    {
        $shipment = Shipment::factory()->create($attributes);
        $shipment->events()->create(['status' => 'received']);
        app(ShipmentStatusService::class)->assign($shipment, $this->courier);

        return $shipment->fresh();
    }

    private function signature(): string
    {
        $image = imagecreatetruecolor(300, 120);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imageline($image, 10, 60, 290, 70, imagecolorallocate($image, 0, 0, 0));
        ob_start();
        imagepng($image);

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }

    public function test_courier_sees_only_their_deliveries(): void
    {
        $mine = $this->assigned();
        $other = User::factory()->courier()->create();
        $theirs = Shipment::factory()->create(['customer_name' => 'Otra Persona']);
        app(ShipmentStatusService::class)->assign($theirs, $other);

        $this->actingAs($this->courier);
        $this->get('/panel')->assertRedirect(route('panel.deliveries.index'));
        $this->get('/panel/entregas')->assertOk()->assertSee($mine->tracking_code)->assertDontSee($theirs->tracking_code);
        $this->get(route('panel.deliveries.show', $theirs))->assertNotFound();
        $this->get(route('panel.shipments.index'))->assertForbidden();

        $this->get(route('panel.deliveries.show', $mine))->assertOk()
            ->assertSee('waze.com/ul', false)
            ->assertSee('https://wa.me/50688881234', false)
            ->assertSee('Llego en 10 minutos')
            ->assertSee(rawurlencode($mine->trackingUrl()), false);
    }

    public function test_courier_delivers_cash_on_delivery_with_photo_signature_and_payment(): void
    {
        $shipment = $this->assigned(['cod_amount' => 15500, 'currency' => 'CRC']);
        $this->actingAs($this->courier);

        $this->put(route('panel.deliveries.update', $shipment), ['status' => 'on_the_way'])->assertRedirect(route('panel.deliveries.show', $shipment));
        $this->assertSame('on_the_way', $shipment->fresh()->status);
        Notification::assertSentTo(new AnonymousNotifiable, ShipmentStatusChanged::class);

        // Contra entrega: por defecto se piden foto, firma y confirmar el cobro.
        $this->post(route('panel.deliveries.deliver', $shipment), ['recipient_name' => 'Ana'])
            ->assertSessionHasErrors(['photo', 'signature', 'collected']);
        $this->post(route('panel.deliveries.deliver', $shipment), [
            'recipient_name' => 'Ana', 'photo' => UploadedFile::fake()->image('p.jpg'), 'collected' => '1',
            'signature' => 'data:image/png;base64,'.base64_encode('<script>no</script>'),
        ])->assertSessionHasErrors('signature');
        $this->assertSame('on_the_way', $shipment->fresh()->status);

        $this->post(route('panel.deliveries.deliver', $shipment), [
            'recipient_name' => 'Ana Cliente',
            'photo' => UploadedFile::fake()->image('paquete.jpg', 800, 600),
            'signature' => $this->signature(),
            'collected' => '1',
            'latitude' => '9.9180000',
            'longitude' => '-84.1400000',
        ])->assertRedirect(route('panel.deliveries.index'));

        $shipment->refresh();
        $this->assertSame('delivered', $shipment->status);
        $this->assertTrue($shipment->cod_collected);
        $this->assertSame(1, $shipment->attempts);
        $this->assertNotNull($shipment->delivered_at);
        $attempt = DeliveryAttempt::query()->sole();
        $this->assertTrue($attempt->collected);
        Storage::disk('local')->assertExists([$attempt->photo_path, $attempt->signature_path]);

        $this->get(route('tracking.show', $shipment->tracking_code))->assertSee('¡Pedido entregado!')->assertSee('Recibió Ana Cliente');

        // El personal ve la foto y la firma; el transportista no entra al panel de envíos.
        $this->get(route('panel.shipments.file', [$shipment, $attempt, 'foto']))->assertForbidden();
        $this->actingAs(User::factory()->dispatcher()->create());
        $this->get(route('panel.shipments.show', $shipment))->assertOk()->assertSee('Entregado a Ana Cliente')->assertSee('ver ubicación');
        $this->get(route('panel.shipments.file', [$shipment, $attempt, 'foto']))->assertOk();
        $this->get(route('panel.shipments.file', [$shipment, $attempt, 'firma']))->assertOk();
    }

    public function test_failed_attempts_are_rescheduled_and_return_at_the_limit(): void
    {
        app(Settings::class)->set('delivery.max_attempts', 2);
        $shipment = $this->assigned();
        $this->actingAs($this->courier);
        $this->put(route('panel.deliveries.update', $shipment), ['status' => 'on_the_way']);

        $this->post(route('panel.deliveries.fail', $shipment), ['reason' => 'other'])->assertSessionHasErrors('note');
        $this->post(route('panel.deliveries.fail', $shipment), ['reason' => 'not_home', 'retry_on' => now()->addDay()->toDateString()])
            ->assertRedirect(route('panel.deliveries.index'));

        $shipment->refresh();
        $this->assertSame('failed', $shipment->status);
        $this->assertSame(1, $shipment->attempts);
        $this->assertSame(now()->addDay()->toDateString(), $shipment->delivery_date->toDateString());

        $this->get(route('tracking.show', $shipment->tracking_code))
            ->assertSee('No pudimos entregar tu pedido')->assertSee('Intento fallido')->assertSee('Lo intentaremos de nuevo');
        $this->get('/panel/entregas')->assertSee($shipment->tracking_code)->assertSee('1 intento');
        $this->get(route('panel.deliveries.show', $shipment))->assertSee('Reintentar: voy en camino');

        $this->put(route('panel.deliveries.update', $shipment), ['status' => 'on_the_way']);
        $this->post(route('panel.deliveries.fail', $shipment), ['reason' => 'refused'])->assertRedirect(route('panel.deliveries.index'));

        $shipment->refresh();
        $this->assertSame('returned', $shipment->status);
        $this->assertSame(2, $shipment->attempts);
        $this->assertNull($shipment->delivery_date);
        $this->get(route('tracking.show', $shipment->tracking_code))->assertSee('Devuelto a la bodega');
        $this->get('/panel/entregas')->assertDontSee($shipment->tracking_code);

        // Desde la bodega se vuelve a asignar o se cancela.
        $this->assertSame(['assigned', 'cancelled'], $shipment->allowedTransitions());
    }

    public function test_proof_can_be_optional(): void
    {
        app(Settings::class)->setMany(['delivery.photo_required' => 'never', 'delivery.signature_required' => 'never']);
        $shipment = $this->assigned();

        $this->actingAs($this->courier)->post(route('panel.deliveries.deliver', $shipment), ['recipient_name' => 'Portero'])
            ->assertRedirect(route('panel.deliveries.index'));
        $this->assertSame('delivered', $shipment->fresh()->status);
    }
}
