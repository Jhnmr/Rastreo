<?php

namespace Tests\Feature;

use App\Models\CashClosing;
use App\Models\CourierEarning;
use App\Models\CourierExpense;
use App\Models\CourierLocation;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Zone;
use App\Services\DeliveryService;
use App\Services\DistanceService;
use App\Services\ShipmentStatusService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Pago al transportista, cierre de caja, gastos, reportes y calificación del cliente. */
class PayTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $courier;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
        app(Settings::class)->setMany(['delivery.photo_required' => 'never', 'delivery.signature_required' => 'never']);
        $this->admin = User::factory()->admin()->create();
        $this->courier = User::factory()->courier()->create(['name' => 'Carlos Ruiz']);
    }

    /** Envío en camino con el transportista. */
    private function outForDelivery(array $attributes = []): Shipment
    {
        $shipment = Shipment::factory()->create($attributes);
        app(ShipmentStatusService::class)->assign($shipment, $this->courier);
        app(ShipmentStatusService::class)->change($shipment->fresh(), 'on_the_way');

        return $shipment->fresh();
    }

    private function deliver(Shipment $shipment): void
    {
        app(DeliveryService::class)->deliver($shipment, $this->courier, ['recipient_name' => 'Ana', 'collected' => true], null, null);
    }

    public function test_deliveries_and_failures_earn_with_the_rates_of_the_day(): void
    {
        $far = Zone::query()->create(['name' => 'Lejos', 'places' => ['Puriscal'], 'delivery_bonus' => 700]);
        $this->deliver($this->outForDelivery(['city' => 'Puriscal', 'package_size' => 'large']));
        $failed = $this->outForDelivery();
        app(DeliveryService::class)->fail($failed, $this->courier, ['reason' => 'not_home'], null, null);

        $kinds = CourierEarning::query()->pluck('amount', 'kind')->all();
        $this->assertEquals(['delivery' => 1500, 'zone_bonus' => 700, 'size_bonus' => 800, 'failed' => 500], $kinds);
        $this->assertSame('Lejos', CourierEarning::query()->where('kind', 'zone_bonus')->value('description'));

        // Cambiar la tarifa no toca lo ya ganado.
        app(Settings::class)->set('pay.per_delivery', 2000);
        $this->assertEquals(1500, CourierEarning::query()->where('kind', 'delivery')->value('amount'));
        $this->assertSame($far->id, Shipment::query()->where('city', 'Puriscal')->value('zone_id'));
    }

    public function test_cash_closing_compares_collected_cash_and_adds_kilometers(): void
    {
        $this->deliver($this->outForDelivery(['cod_amount' => 12000, 'currency' => 'CRC']));
        $this->deliver($this->outForDelivery(['cod_amount' => 8000, 'currency' => 'CRC']));
        // Recorrido: unos 2,2 km hacia el este, más un punto impreciso que no cuenta.
        foreach ([[9.9300, -84.1000, 10], [9.9300, -84.0900, 10], [9.9300, -84.0800, 10], [9.9900, -84.0000, 900]] as $index => [$lat, $lng, $accuracy]) {
            CourierLocation::query()->create(['user_id' => $this->courier->id, 'latitude' => $lat, 'longitude' => $lng, 'accuracy' => $accuracy, 'recorded_at' => now()->subMinutes(30 - $index * 5)]);
        }
        $this->assertEqualsWithDelta(2.19, app(DistanceService::class)->kilometers($this->courier, app(Settings::class)->today()), 0.02);

        $dispatcher = User::factory()->dispatcher()->create();
        $this->actingAs($dispatcher);
        $today = app(Settings::class)->today()->toDateString();
        $this->get(route('panel.closings.index'))->assertOk()->assertSee('Carlos Ruiz')->assertSee('CRC 20,000.00');
        $this->post(route('panel.closings.store', $this->courier), ['day' => $today, 'received' => ['CRC' => 19000]])
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'diferencia'));

        $closing = CashClosing::query()->sole();
        $this->assertSame(['CRC' => -1000.0], $closing->differences());
        $this->assertSame(2, $closing->deliveries);
        $km = CourierEarning::query()->where('kind', 'kilometers')->sole();
        $this->assertEqualsWithDelta(219, $km->amount, 3);

        // Un día se cierra una sola vez; el administrador puede borrar el cierre para rehacerlo.
        $this->post(route('panel.closings.store', $this->courier), ['day' => $today, 'received' => ['CRC' => 20000]])->assertSessionHasErrors('day');
        $this->delete(route('panel.closings.destroy', $closing))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('panel.closings.destroy', $closing))->assertRedirect();
        $this->assertSame(0, CourierEarning::query()->where('kind', 'kilometers')->count());
    }

    public function test_expenses_are_reviewed_and_paid_with_the_next_payout(): void
    {
        $this->actingAs($this->courier);
        $today = app(Settings::class)->today()->toDateString();
        $this->post(route('panel.expenses.store'), ['day' => $today, 'category' => 'fuel', 'amount' => 5000])->assertSessionHasErrors('receipt');
        $this->post(route('panel.expenses.store'), ['day' => $today, 'category' => 'fuel', 'amount' => 5000, 'receipt' => UploadedFile::fake()->image('factura.jpg')])
            ->assertRedirect(route('panel.expenses.mine'));
        $this->post(route('panel.expenses.store'), ['day' => $today, 'category' => 'parking', 'amount' => 1000, 'receipt' => UploadedFile::fake()->image('ticket.jpg')]);
        [$fuel, $parking] = CourierExpense::query()->orderBy('id')->get()->all();
        $this->get(route('panel.expenses.receipt', $fuel))->assertOk();
        $this->get(route('panel.expenses.index'))->assertForbidden();

        $this->actingAs($this->admin);
        $this->get(route('panel.expenses.index'))->assertOk()->assertSee('Carlos Ruiz');
        $this->put(route('panel.expenses.review', $parking), ['decision' => 'reject'])->assertSessionHasErrors('review_note');
        $this->put(route('panel.expenses.review', $parking), ['decision' => 'reject', 'review_note' => 'Sin factura legible']);
        $this->put(route('panel.expenses.review', $fuel), ['decision' => 'approve'])->assertSessionHas('status');
        $this->put(route('panel.expenses.review', $fuel), ['decision' => 'approve'])->assertSessionHasErrors('status');

        $this->deliver($this->outForDelivery());
        $this->post(route('panel.pay.adjust', $this->courier), ['amount' => -500, 'description' => 'Adelanto']);
        $this->get(route('panel.pay.show', $this->courier))->assertOk()->assertSee('CRC 6,000.00');

        $this->post(route('panel.pay.settle', $this->courier), ['until' => $today, 'method' => 'SINPE'])
            ->assertSessionHas('status', 'Pago registrado: CRC 6,000.00.');
        $this->assertSame(0, CourierEarning::query()->whereNull('payout_id')->count());
        $this->post(route('panel.pay.settle', $this->courier), ['until' => $today])->assertSessionHasErrors('until');

        // El transportista ve su pago; otro rol no entra a los pagos.
        $this->actingAs($this->courier)->get(route('panel.pay.mine'))->assertOk()->assertSee('CRC 6,000.00')->assertSee('SINPE');
        $this->actingAs(User::factory()->dispatcher()->create())->get(route('panel.pay.index'))->assertForbidden();
    }

    public function test_reports_in_screen_pdf_and_excel(): void
    {
        $this->deliver($this->outForDelivery(['cod_amount' => 3000, 'currency' => 'CRC']));
        $this->actingAs($this->admin);

        $this->get(route('panel.reports.index'))->assertOk()->assertSee('Carlos Ruiz')->assertSee('100%')->assertSee('CRC 3,000.00');
        $pdf = $this->get(route('panel.reports.index', ['formato' => 'pdf']));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $excel = $this->get(route('panel.reports.index', ['formato' => 'excel', 'desde' => '2026-01-01', 'hasta' => '2026-12-31']));
        $excel->assertOk()->assertDownload('transportistas-2026-01-01-2026-12-31.xlsx');
    }

    public function test_customer_rates_the_delivery_once(): void
    {
        $shipment = $this->outForDelivery();
        $this->get(route('tracking.show', $shipment->tracking_code))->assertDontSee('¿Cómo estuvo tu entrega?');
        $this->post(route('tracking.rate', $shipment->tracking_code), ['stars' => 5])->assertNotFound();

        $this->deliver($shipment);
        $this->get(route('tracking.show', $shipment->tracking_code))->assertSee('¿Cómo estuvo tu entrega?');
        $this->post(route('tracking.rate', $shipment->tracking_code), ['stars' => 7])->assertSessionHasErrors('stars');
        $this->post(route('tracking.rate', $shipment->tracking_code), ['stars' => 4, 'comment' => '<b>Muy amable</b>'])->assertRedirect();
        $this->post(route('tracking.rate', $shipment->tracking_code), ['stars' => 1]);

        $rating = $shipment->rating()->sole();
        $this->assertSame([4, 'Muy amable', $this->courier->id], [$rating->stars, $rating->comment, $rating->courier_id]);
        $this->actingAs($this->courier)->get(route('panel.pay.mine'))->assertSee('4.0')->assertSee('Muy amable');
    }
}
