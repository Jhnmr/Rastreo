<?php

namespace Tests\Feature;

use App\Models\CourierDocument;
use App\Models\User;
use App\Models\Zone;
use App\Notifications\DocumentsExpiring;
use App\Services\CourierCompliance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Ficha del transportista: datos laborales, vehículo, zonas y documentos con vencimiento. */
class CourierTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $courier;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
        $this->courier = User::factory()->courier()->create(['name' => 'Carlos Ruiz']);
    }

    public function test_admin_fills_the_profile_and_zones(): void
    {
        $zone = Zone::query()->create(['name' => 'Oeste', 'places' => ['Escazú', 'Santa Ana']]);
        $this->actingAs($this->admin);

        $this->get(route('panel.couriers.show', $this->courier))->assertOk()->assertSee('Documentos vencidos o faltantes');
        $this->put(route('panel.couriers.update', $this->courier), [
            'national_id' => '1-1111-1111', 'vehicle_type' => 'motorcycle', 'vehicle_plate' => 'mot 123', 'license_category' => 'A2',
            'daily_capacity' => 25, 'emergency_contact_name' => 'María', 'emergency_contact_phone' => '+506 8000 0000', 'zones' => [$zone->id],
        ])->assertRedirect(route('panel.couriers.show', $this->courier));

        $profile = $this->courier->fresh()->courierProfile;
        $this->assertSame('MOT 123', $profile->vehicle_plate);
        $this->assertSame(25, $profile->daily_capacity);
        $this->assertTrue($this->courier->zones()->whereKey($zone->id)->exists());

        // Solo transportistas tienen ficha, y solo el administrador la ve.
        $this->get(route('panel.couriers.show', $this->admin))->assertNotFound();
        $this->actingAs(User::factory()->dispatcher()->create());
        $this->get(route('panel.couriers.show', $this->courier))->assertForbidden();
    }

    public function test_documents_decide_compliance(): void
    {
        $compliance = app(CourierCompliance::class);
        $this->actingAs($this->admin);

        // Moto: licencia, marchamo, RTV y seguro obligatorios. Sin nada, queda bloqueado.
        $this->assertSame('blocked', $compliance->check($this->courier)['status']);

        foreach (['license', 'marchamo', 'rtv'] as $type) {
            $this->post(route('panel.couriers.documents.store', $this->courier), ['type' => $type, 'expires_on' => now()->addYear()->toDateString()])->assertRedirect();
        }
        $this->post(route('panel.couriers.documents.store', $this->courier), [
            'type' => 'insurance', 'number' => 'POL-1', 'expires_on' => now()->addDays(10)->toDateString(),
            'file' => UploadedFile::fake()->create('poliza.pdf', 200, 'application/pdf'),
        ])->assertRedirect();

        $check = $compliance->check($this->courier->fresh());
        $this->assertSame('warning', $check['status']);
        // Cada documento aparece una sola vez.
        $this->assertCount(4, $check['items']);
        $insurance = CourierDocument::query()->where('type', 'insurance')->sole();
        Storage::disk('local')->assertExists($insurance->file_path);
        $this->get(route('panel.couriers.documents.file', [$this->courier, $insurance]))->assertOk();

        // Renovar: el nuevo cuenta y el viejo queda de historial.
        $this->post(route('panel.couriers.documents.store', $this->courier), ['type' => 'insurance', 'expires_on' => now()->addYear()->toDateString()]);
        $this->assertSame('ok', $compliance->check($this->courier->fresh())['status']);

        // Un documento obligatorio vencido bloquea.
        CourierDocument::query()->where('type', 'license')->update(['expires_on' => now()->subDay()->toDateString()]);
        $this->assertSame('blocked', $compliance->check($this->courier->fresh())['status']);

        // En bicicleta no se exigen.
        $this->put(route('panel.couriers.update', $this->courier), ['vehicle_type' => 'bicycle']);
        $this->assertSame('warning', $compliance->check($this->courier->fresh())['status']);

        $this->delete(route('panel.couriers.documents.destroy', [$this->courier, $insurance]))->assertRedirect();
        Storage::disk('local')->assertMissing($insurance->file_path);
        $this->post(route('panel.couriers.documents.store', $this->courier), ['type' => 'invented'])->assertSessionHasErrors('type');
    }

    public function test_courier_sees_document_warnings_and_admins_get_a_summary(): void
    {
        $this->courier->documents()->create(['type' => 'license', 'expires_on' => now()->subDays(2)->toDateString()]);

        $this->actingAs($this->courier)->get(route('panel.deliveries.index'))
            ->assertOk()->assertSee('Revisa tus documentos')->assertSee('Licencia de conducir');

        $this->artisan('rastreo:document-alerts')->assertSuccessful();
        Notification::assertSentTo(new AnonymousNotifiable, DocumentsExpiring::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === $this->admin->email
                && collect($notification->rows)->contains(fn ($row) => $row['name'] === 'Carlos Ruiz' && $row['state'] === 'expired'));
    }
}
