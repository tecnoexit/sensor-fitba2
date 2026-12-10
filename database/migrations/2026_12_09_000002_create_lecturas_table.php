<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lecturas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dispositivo_id')
                ->constrained('dispositivos')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // La fecha/hora la asigna SIEMPRE el servidor (UTC).
            $table->dateTime('fecha_utc', 3);

            // Hash del contenido de la lectura: evita duplicados por reintentos.
            $table->char('lectura_hash', 64);

            // Tiempo de la sonda (uptime, sin RTC)
            $table->unsignedInteger('uptime_s')->nullable();
            $table->unsignedInteger('boot_count')->nullable();

            // Tres estratos
            $table->decimal('temp_alto', 5, 2)->nullable();
            $table->decimal('hum_alto', 5, 2)->nullable();
            $table->decimal('temp_medio', 5, 2)->nullable();
            $table->decimal('hum_medio', 5, 2)->nullable();
            $table->decimal('temp_bajo', 5, 2)->nullable();
            $table->decimal('hum_bajo', 5, 2)->nullable();

            // Luz
            $table->unsignedInteger('luminosity')->nullable();
            $table->unsignedSmallInteger('infrared')->nullable();
            $table->unsignedSmallInteger('full_spectrum')->nullable();
            $table->boolean('luz_saturado')->nullable();
            $table->unsignedTinyInteger('luz_ganancia')->nullable();
            $table->unsignedSmallInteger('luz_integracion_dms')->nullable();
            $table->decimal('luz_escala', 8, 3)->nullable();

            // Diagnóstico instantáneo
            $table->string('firmware_version', 16)->nullable();
            $table->string('reset_reason', 16)->nullable();
            $table->unsignedInteger('free_heap')->nullable();
            $table->unsignedInteger('min_free_heap')->nullable();
            $table->smallInteger('rssi')->nullable();

            // Contadores acumulativos (snapshot)
            $table->unsignedInteger('cnt_power_on')->nullable();
            $table->unsignedInteger('cnt_brownout')->nullable();
            $table->unsignedInteger('cnt_crash_panic')->nullable();
            $table->unsignedInteger('cnt_wdt_reset')->nullable();
            $table->unsignedInteger('cnt_sw_reset')->nullable();
            $table->unsignedInteger('cnt_upload_ok')->nullable();
            $table->unsignedInteger('cnt_upload_fail')->nullable();
            $table->unsignedInteger('cnt_read_ok')->nullable();
            $table->unsignedInteger('cnt_read_fail')->nullable();

            // Payload original (red de seguridad si el firmware agrega campos)
            $table->json('payload_json')->nullable();

            $table->timestamps();

            $table->unique(['dispositivo_id', 'lectura_hash']);
            $table->index(['dispositivo_id', 'fecha_utc']);
            $table->index('fecha_utc');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lecturas');
    }
};
