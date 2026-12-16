<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\CourierEarning;
use App\Models\HelpArticle;
use App\Models\Shipment;
use App\Models\Store;
use App\Models\User;
use App\Notifications\ClaimUpdated;
use App\Services\DeliveryService;
use App\Services\ShipmentStatusService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Reclamos, devoluciones y reembolsos con reglas automáticas, y la ayuda. */
class ClaimTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $courier;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
        Http::fake(['*' => Http::response(['ok' => true])]);
        app(Settings::class)->setMany(['delivery.photo_required' => 'never', 'delivery.signature_required' => 'never']);
        $this->admin = User::factory()->admin()->create();
        $this->courier = User::factory()->courier()->create(['name' => 'Carlos Ruiz']);
    }

    private function delivered(array $attributes = []): Shipment
    {
        $shipment = Shipment::factory()->create($attributes + ['currency' => 'CRC']);
        app(ShipmentStatusService::class)->assign($shipment, $this->courier);
        app(ShipmentStatusService::class)->change($shipment->fresh(), 'on_the_way');
        app(DeliveryService::class)->deliver($shipment->fresh(), $this->courier, ['recipient_name' => 'Ana'], null, null);

        return $shipment->fresh();
    }

    public function test_only_delivered_shipments_within_the_window_can_be_claimed(): void
    {
        $pending = Shipment::factory()->create();
        $this->get(route('tracking.claim', $pending->tracking_code))->assertOk()->assertSee('Solo se puede reclamar un pedido entregado.');
        $this->post(route('tracking.claim.store', $pending->tracking_code), ['type' => 'other', 'requested' => 'refund', 'description' => 'Nunca llegó nada a mi casa'])
            ->assertSessionHasErrors('type');

        $shipment = $this->delivered();
        $this->get(route('tracking.show', $shipment->tracking_code))->assertSee('¿Algún problema con tu pedido?');
        $this->post(route('tracking.claim.store', $shipment->tracking_code), ['type' => 'damaged', 'requested' => 'refund', 'description' => 'Llegó la caja rota'])
            ->assertSessionHasErrors('photo');

        $this->travel(8)->days();
        $this->get(route('tracking.claim', $shipment->tracking_code))->assertSee('El plazo para reclamar es de 7 días');
    }

    public function test_small_refund_with_photo_is_approved_automatically_and_the_store_hears_about_it(): void
    {
        $store = new Store(['name' => 'Tienda', 'webhook_url' => 'https://tienda.test/rastreo', 'notify_customers' => true, 'active' => true]);
        $store->issueToken();
        $store->forceFill(['webhook_secret' => 'secreto'])->save();
        $shipment = $this->delivered(['store_id' => $store->id, 'external_reference' => 'PED-1']);

        $this->post(route('tracking.claim.store', $shipment->tracking_code), [
            'type' => 'damaged', 'requested' => 'refund', 'description' => 'La camisa llegó rota', 'amount' => 6000,
            'photo' => UploadedFile::fake()->image('rota.jpg'),
        ])->assertRedirect(route('tracking.claim', $shipment->tracking_code));

        $claim = Claim::query()->sole();
        $this->assertSame(['approved', 'refund', 6000.0, true], [$claim->status, $claim->decision, $claim->refund_amount, $claim->automatic]);
        Notification::assertSentTo(new AnonymousNotifiable, ClaimUpdated::class);
        Http::assertSent(fn (Request $request) => $request['event'] === 'claim.updated' && $request['refund_amount'] == 6000 && $request['external_reference'] === 'PED-1');
        $this->get(route('tracking.claim', $shipment->tracking_code))->assertSee($claim->code)->assertSee('Aprobado');

        // Con un reclamo en curso no se abre otro.
        $this->post(route('tracking.claim.store', $shipment->tracking_code), ['type' => 'other', 'requested' => 'refund', 'description' => 'Otro problema más'])
            ->assertSessionHasErrors('type');

        // El administrador lo cierra cuando paga.
        $this->actingAs($this->admin)->post(route('panel.claims.resolve', $claim), ['resolution_note' => 'SINPE 123'])->assertRedirect();
        $this->assertSame('resolved', $claim->fresh()->status);
    }

    public function test_big_or_repeated_claims_wait_for_a_person_who_can_charge_the_courier(): void
    {
        $first = $this->delivered(['customer_phone' => '+506 8888 0000']);
        $second = $this->delivered(['customer_phone' => '+506 8888 0000']);
        $photo = fn () => UploadedFile::fake()->image('foto.jpg');

        // Demasiado alto para la regla automática.
        $this->post(route('tracking.claim.store', $first->tracking_code), ['type' => 'missing_item', 'requested' => 'refund', 'description' => 'Faltó el pantalón', 'amount' => 25000, 'photo' => $photo()]);
        // Pequeño, pero el mismo cliente ya reclamó hace poco.
        $this->post(route('tracking.claim.store', $second->tracking_code), ['type' => 'missing_item', 'requested' => 'refund', 'description' => 'Faltó una media', 'amount' => 2000, 'photo' => $photo()]);
        $this->assertSame(2, Claim::query()->where('status', 'open')->count());

        $claim = $first->claims()->sole();
        $this->actingAs(User::factory()->dispatcher()->create())->get(route('panel.claims.index'))->assertForbidden();
        $this->actingAs($this->admin);
        $this->get(route('panel.claims.index'))->assertOk()->assertSee($claim->code);
        $this->get(route('panel.claims.show', $claim))->assertOk()->assertSee('Faltó el pantalón')->assertSee('Descontar a Carlos Ruiz');
        $this->get(route('panel.claims.photo', $claim))->assertOk();

        $this->put(route('panel.claims.decide', $claim), ['action' => 'reject'])->assertSessionHasErrors('decision_note');
        $this->put(route('panel.claims.decide', $claim), ['action' => 'approve', 'decision' => 'refund', 'refund_amount' => 20000, 'courier_charge' => 5000, 'decision_note' => 'Te devolvemos el pantalón'])
            ->assertRedirect(route('panel.claims.show', $claim));
        $claim->refresh();
        $this->assertSame([20000.0, 5000.0], [$claim->refund_amount, $claim->courier_charge]);
        $this->assertEquals(-5000, CourierEarning::query()->where('kind', 'adjustment')->value('amount'));

        $other = $second->claims()->sole();
        $this->put(route('panel.claims.decide', $other), ['action' => 'reject', 'decision_note' => 'La foto muestra el paquete completo'])->assertRedirect();
        $this->assertSame('rejected', $other->fresh()->status);
        $this->put(route('panel.claims.decide', $other), ['action' => 'approve', 'decision' => 'refund', 'refund_amount' => 1])->assertSessionHasErrors('status');
    }

    public function test_return_request_schedules_a_pickup_that_closes_the_claim_at_the_warehouse(): void
    {
        app(Settings::class)->set('claims.warehouse_address', 'Bodega Pavas');
        $shipment = $this->delivered(['customer_name' => 'Luis Pérez', 'address' => 'Casa 4']);

        $this->post(route('tracking.claim.store', $shipment->tracking_code), ['type' => 'return_request', 'description' => 'No me quedó la talla'])
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'aprobado'));
        $claim = Claim::query()->sole();
        $pickup = $claim->returnShipment;
        $this->assertSame(['approved', 'return_pickup', 'return', 'Casa 4'], [$claim->status, $claim->decision, $pickup->kind, $pickup->address]);
        $this->assertStringContainsString('Bodega Pavas', $pickup->notes);
        $this->get(route('tracking.show', $pickup->tracking_code))->assertSee('recolección de tu devolución')->assertDontSee('¿Algún problema con tu pedido?');

        // El transportista la recoge y la entrega en la bodega: el reclamo se cierra solo.
        app(ShipmentStatusService::class)->assign($pickup, $this->courier);
        app(ShipmentStatusService::class)->change($pickup->fresh(), 'on_the_way');
        app(DeliveryService::class)->deliver($pickup->fresh(), $this->courier, ['recipient_name' => 'Bodega'], null, null);
        $this->assertSame('resolved', $claim->fresh()->status);
    }

    public function test_help_pages_and_faq(): void
    {
        $this->get(route('help.customer'))->assertOk()->assertSee('Reclamos y devoluciones')->assertSee('7 días');
        $this->actingAs($this->courier)->get(route('panel.help.staff'))->assertOk()->assertSee('Guía del transportista')->assertDontSee('Guía de administración');

        $this->actingAs($this->admin);
        $this->get(route('panel.help.staff'))->assertSee('Guía de administración');
        $this->post(route('panel.help.store'), ['audience' => 'customer', 'title' => '¿Hacen envíos los domingos?', 'body' => 'No, de **lunes a sábado**. <script>alert(1)</script>', 'published' => '1'])
            ->assertRedirect(route('panel.help.index'));
        $this->post(route('panel.help.store'), ['audience' => 'staff', 'title' => 'Uniforme', 'body' => 'Siempre con la camisa', 'published' => '0']);

        $this->get(route('help.customer'))->assertSee('¿Hacen envíos los domingos?')->assertSee('<strong>lunes a sábado</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('Uniforme');
        $this->assertFalse(HelpArticle::query()->where('title', 'Uniforme')->value('published'));
        $this->actingAs($this->courier)->get(route('panel.help.index'))->assertForbidden();
    }
}
