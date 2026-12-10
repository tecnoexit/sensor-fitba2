<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispositivos', function (Blueprint $table) {
            $table->id();

            $table->string('device_id', 64)->unique();
            $table->string('nombre', 128)->nullable();
            $table->string('ubicacion', 255)->nullable();
            $table->decimal('latitud', 9, 6)->nullable();
            $table->decimal('longitud', 9, 6)->nullable();

            // Autenticación: se guarda el hash SHA-256 de la clave.
            $table->char('api_key_hash', 64);
            $table->string('api_key_hint', 8)->nullable();

            // Operación
            $table->unsignedInteger('intervalo_sugerido_s')->default(600);
            $table->unsignedInteger('offline_minutos')->default(30);

            // Umbrales de alerta (opcionales)
            $table->decimal('umbral_temp_min', 5, 2)->nullable();
            $table->decimal('umbral_temp_max', 5, 2)->nullable();
            $table->decimal('umbral_hum_min', 5, 2)->nullable();
            $table->decimal('umbral_hum_max', 5, 2)->nullable();

            $table->string('firmware_version', 16)->nullable();
            $table->text('notas')->nullable();

            // Estado
            $table->boolean('activo')->default(true);
            $table->dateTime('ultimo_contacto_utc')->nullable();
            $table->dateTime('ultima_lectura_utc')->nullable();

            $table->timestamps();

            $table->index('activo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispositivos');
    }
};
