<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etapa 12: ficha del transportista, documentos con vencimiento, zonas de reparto,
 * orden de la ruta del día y ubicación del celular mientras reparte.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Ficha laboral y del vehículo (una por transportista).
        Schema::create('courier_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('national_id', 30)->nullable();
            $table->date('hired_on')->nullable();
            $table->string('license_category', 20)->nullable();
            // motorcycle · car · van · bicycle · on_foot
            $table->string('vehicle_type', 20)->default('motorcycle');
            $table->string('vehicle_plate', 20)->nullable();
            $table->string('vehicle_description', 120)->nullable();
            // Cuántos paquetes puede llevar en un día como máximo (vacío: sin límite).
            $table->unsignedSmallInteger('daily_capacity')->nullable();
            $table->string('emergency_contact_name', 120)->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->string('notes', 1000)->nullable();
            // Última ubicación conocida, para el mapa sin recorrer el historial.
            $table->decimal('last_latitude', 10, 7)->nullable();
            $table->decimal('last_longitude', 10, 7)->nullable();
            $table->unsignedInteger('last_accuracy')->nullable();
            $table->timestamp('last_located_at')->nullable();
            $table->timestamps();
        });

        // Licencia, marchamo, RTV, seguro, cédula...: número, vencimiento y archivo (disco privado).
        Schema::create('courier_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30)->index();
            $table->string('number', 60)->nullable();
            $table->date('expires_on')->nullable()->index();
            $table->string('file_path')->nullable();
            $table->string('file_name', 160)->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Zonas de reparto: un nombre y la lista de ciudades o provincias que cubre.
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('color', 7)->default('#0d6efd');
            $table->json('places')->nullable();
            $table->string('notes', 500)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('user_zone', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'zone_id']);
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignId('zone_id')->nullable()->after('region')->constrained()->nullOnDelete();
            // Orden de la parada en la ruta del transportista (vacío: al final).
            $table->unsignedSmallInteger('route_position')->nullable()->after('delivery_date');
        });

        // Puntos del celular mientras el transportista tiene paquetes en la calle.
        Schema::create('courier_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('accuracy')->nullable();
            $table->timestamp('recorded_at');
            $table->index(['user_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_locations');
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('zone_id');
            $table->dropColumn('route_position');
        });
        Schema::dropIfExists('user_zone');
        Schema::dropIfExists('zones');
        Schema::dropIfExists('courier_documents');
        Schema::dropIfExists('courier_profiles');
    }
};
