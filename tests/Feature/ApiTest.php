<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\Store;
use App\Models\User;
use App\Notifications\ShipmentStatusChanged;
use App\Services\ShipmentStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** API para tiendas conectadas y avisos a su webhook. */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Http::fake(['*' => Http::response(['ok' => true])]);
        $this->store = new Store(['name' => 'Mi Tienda', 'webhook_url' => 'https://tienda.test/api/rastreo', 'notify_customers' => false, 'active' => true]);
        $this->token = $this->store->issueToken();
    }

    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'external_reference' => 'PED-ABC123',
            'customer' => ['name' => 'Ana Cliente', 'phone' => '+506 8888 1234', 'email' => 'ana@example.test'],
            'locale' => 'es',
            'address' => ['line' => 'Del parque 200 m norte', 'city' => 'Escazú', 'region' => 'San José'],
            'items' => [['name' => 'Camisa', 'quantity' => 2]],
            'cash_on_delivery' => ['amount' => 15500, 'currency' => 'crc'],
        ], $overrides);
    }

    public function test_store_needs_a_valid_token(): void
    {
        $this->postJson('/api/v1/shipments', $this->payload())->assertUnauthorized();
        $this->withToken('rst_falso')->postJson('/api/v1/shipments', $this->payload())->assertUnauthorized();

        $this->store->update(['active' => false]);
        $this->withToken($this->token)->postJson('/api/v1/shipments', $this->payload())->assertUnauthorized();
    }

    public function test_store_creates_a_shipment_once_and_reads_it(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/shipments', ['customer' => []])
            ->assertUnprocessable()->assertJsonValidationErrors(['external_reference', 'customer.name', 'address.line']);

        $created = $this->withToken($this->token)->postJson('/api/v1/shipments', $this->payload())
            ->assertCreated()
            ->assertJsonPath('status', 'received')
            ->assertJsonPath('external_reference', 'PED-ABC123')
            ->json();
        $this->assertStringStartsWith(url('/seguimiento/TRK-'), $created['tracking_url']);

        $shipment = Shipment::query()->sole();
        $this->assertSame('CRC', $shipment->currency);
        $this->assertSame($this->store->id, $shipment->store_id);
        $this->assertNotNull($this->store->fresh()->last_used_at);

        // Reintentar con la misma referencia no duplica.
        $this->withToken($this->token)->postJson('/api/v1/shipments', $this->payload())->assertOk()->assertJsonPath('tracking_code', $created['tracking_code']);
        $this->assertSame(1, Shipment::query()->count());

        $this->withToken($this->token)->getJson('/api/v1/shipments/'.$created['tracking_code'])->assertOk()->assertJsonPath('status_label', 'Recibido');

        // Otra tienda no ve envíos ajenos.
        $other = new Store(['name' => 'Otra', 'active' => true]);
        $otherToken = $other->issueToken();
        $this->withToken($otherToken)->getJson('/api/v1/shipments/'.$created['tracking_code'])->assertNotFound();
    }

    public function test_status_changes_are_sent_signed_to_the_webhook(): void
    {
        $code = $this->withToken($this->token)->postJson('/api/v1/shipments', $this->payload())->json('tracking_code');
        $shipment = Shipment::query()->where('tracking_code', $code)->sole();
        $courier = User::factory()->courier()->create(['name' => 'Carlos']);

        app(ShipmentStatusService::class)->assign($shipment, $courier);
        app(ShipmentStatusService::class)->change($shipment, 'on_the_way', null, $courier);

        Http::assertSent(function (Request $request) use ($code) {
            $expected = 'sha256='.hash_hmac('sha256', $request->body(), $this->store->fresh()->webhook_secret);

            return $request->url() === 'https://tienda.test/api/rastreo'
                && $request['tracking_code'] === $code
                && $request['status'] === 'on_the_way'
                && $request['external_reference'] === 'PED-ABC123'
                && $request->header('X-Rastreo-Signature')[0] === $expected;
        });
        // La tienda avisa a sus clientes, así que Rastreo no les escribe.
        Notification::assertNotSentTo(new AnonymousNotifiable, ShipmentStatusChanged::class);
    }

    public function test_store_cancels_until_it_is_delivered(): void
    {
        $code = $this->withToken($this->token)->postJson('/api/v1/shipments', $this->payload())->json('tracking_code');
        $this->withToken($this->token)->postJson("/api/v1/shipments/{$code}/cancel", ['reason' => 'Pedido anulado'])
            ->assertOk()->assertJsonPath('status', 'cancelled');
        $this->withToken($this->token)->postJson("/api/v1/shipments/{$code}/cancel")->assertStatus(409);
    }
}
