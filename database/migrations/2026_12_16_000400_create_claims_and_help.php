<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Etapa 14: reclamos, devoluciones y reembolsos, y páginas de ayuda. */
return new class extends Migration
{
    public function up(): void
    {
        // delivery (entrega normal) · return (recolección de una devolución hacia la bodega).
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('kind', 10)->default('delivery')->after('tracking_code');
        });

        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            // damaged · missing_item · wrong_item · not_received · return_request · other
            $table->string('type', 20);
            $table->string('description', 1000);
            $table->string('photo_path')->nullable();
            // refund · replacement · return_pickup
            $table->string('requested', 20);
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('currency', 3)->nullable();
            // open · approved · rejected · resolved
            $table->string('status', 10)->default('open')->index();
            // Qué se decidió: refund · replacement · return_pickup · none
            $table->string('decision', 20)->nullable();
            $table->decimal('refund_amount', 12, 2)->nullable();
            $table->string('decision_note', 500)->nullable();
            // true si lo decidieron las reglas automáticas.
            $table->boolean('automatic')->default(false);
            $table->foreignId('return_shipment_id')->nullable()->constrained('shipments')->nullOnDelete();
            $table->decimal('courier_charge', 12, 2)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('resolution_note', 500)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // Preguntas frecuentes que el administrador escribe; las guías fijas viven en las vistas.
        Schema::create('help_articles', function (Blueprint $table) {
            $table->id();
            // customer · staff
            $table->string('audience', 10)->index();
            $table->string('title', 160);
            $table->text('body');
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('published')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('help_articles');
        Schema::dropIfExists('claims');
        Schema::table('shipments', fn (Blueprint $table) => $table->dropColumn('kind'));
    }
};
