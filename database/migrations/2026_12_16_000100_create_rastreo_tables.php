<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ajustes guardados desde el panel; los valores por defecto viven en config/rastreo.php.
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        // Tiendas (u otros sistemas) que mandan envíos por la API. El token se guarda como hash.
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('token_hash', 64)->unique();
            $table->string('token_hint', 12);
            $table->string('webhook_url', 500)->nullable();
            $table->text('webhook_secret')->nullable();
            // Si la tienda ya le escribe al cliente, Rastreo no le manda correos.
            $table->boolean('notify_customers')->default(true);
            $table->boolean('active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_reference', 60)->nullable();
            $table->string('tracking_code', 16)->unique();
            // received · assigned · on_the_way · failed · returned · delivered · cancelled
            $table->string('status', 20)->default('received')->index();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_email')->nullable();
            $table->string('locale', 5)->default('es');
            $table->string('address', 255);
            $table->string('city', 120)->nullable();
            $table->string('region', 120)->nullable();
            $table->string('address_reference', 255)->nullable();
            $table->string('notes', 1000)->nullable();
            // Lista corta de lo que lleva: [{"name": "Camisa", "quantity": 2}, ...]
            $table->json('items')->nullable();
            $table->decimal('cod_amount', 12, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->boolean('cod_collected')->default(false);
            $table->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->date('delivery_date')->nullable()->index();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->unique(['store_id', 'external_reference']);
        });

        // Historial de estados (lo que ve el cliente en el seguimiento).
        Schema::create('shipment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('note', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        // Cada intento de entrega: entregado (con prueba) o fallido (con motivo).
        Schema::create('delivery_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();
            // delivered · failed
            $table->string('outcome', 20)->index();
            // not_home · wrong_address · unreachable · refused · damaged · other
            $table->string('reason', 30)->nullable();
            $table->string('note', 500)->nullable();
            $table->string('recipient_name', 120)->nullable();
            $table->string('photo_path')->nullable();
            $table->string('signature_path')->nullable();
            $table->boolean('collected')->default(false);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        // Registro de actividad del personal.
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('description', 500);
            $table->nullableMorphs('subject');
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('delivery_attempts');
        Schema::dropIfExists('shipment_events');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('stores');
        Schema::dropIfExists('settings');
    }
};
