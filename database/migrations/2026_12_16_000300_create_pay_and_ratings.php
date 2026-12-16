<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etapa 13: pago al transportista (movimientos y liquidaciones), cierre de caja del día,
 * gastos con reembolso y calificación del cliente.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tamaño del paquete: small · medium · large (cambia lo que se le paga al transportista).
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('package_size', 10)->default('small')->after('items');
        });

        // Lo que se le paga de más por cada entrega en esta zona (lejos, de difícil acceso...).
        Schema::table('zones', function (Blueprint $table) {
            $table->decimal('delivery_bonus', 12, 2)->default(0)->after('color');
        });

        // Liquidaciones: lo que se le pagó a un transportista por un periodo.
        Schema::create('courier_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('period_from');
            $table->date('period_to');
            $table->decimal('total', 12, 2);
            $table->string('currency', 3);
            $table->string('method', 30)->nullable();
            $table->string('reference', 80)->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->timestamps();
        });

        // Cierre de caja: lo cobrado contra entrega en el día y lo que entregó en la oficina.
        Schema::create('cash_closings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            // {"CRC": 25000} lo cobrado según las entregas · lo que se recibió en la oficina.
            $table->json('expected');
            $table->json('received');
            $table->unsignedInteger('deliveries')->default(0);
            $table->decimal('kilometers', 8, 2)->default(0);
            $table->string('notes', 500)->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'day']);
        });

        // Gastos del transportista (combustible, parqueo...) con comprobante; al aprobarse se le reembolsan.
        Schema::create('courier_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->string('category', 20);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3);
            $table->string('description', 255)->nullable();
            $table->string('receipt_path')->nullable();
            // pending · approved · rejected
            $table->string('status', 10)->default('pending')->index();
            $table->string('review_note', 255)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        // Cada peso que se le debe al transportista, con la tarifa del momento.
        Schema::create('courier_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('day')->index();
            // delivery · failed · zone_bonus · size_bonus · kilometers · expense · adjustment
            $table->string('kind', 20);
            $table->foreignId('shipment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cash_closing_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('expense_id')->nullable()->constrained('courier_expenses')->cascadeOnDelete();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('rate', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3);
            $table->string('description', 255)->nullable();
            $table->foreignId('payout_id')->nullable()->constrained('courier_payouts')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'payout_id']);
        });

        // Calificación del cliente después de recibir (una por envío).
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('stars');
            $table->string('comment', 500)->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
        Schema::dropIfExists('courier_earnings');
        Schema::dropIfExists('courier_expenses');
        Schema::dropIfExists('cash_closings');
        Schema::dropIfExists('courier_payouts');
        Schema::table('zones', fn (Blueprint $table) => $table->dropColumn('delivery_bonus'));
        Schema::table('shipments', fn (Blueprint $table) => $table->dropColumn('package_size'));
    }
};
