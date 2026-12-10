<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos_sistema', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dispositivo_id')
                ->constrained('dispositivos')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->dateTime('fecha_utc');

            $table->enum('tipo', [
                'power_on',
                'brownout',
                'crash',
                'watchdog',
                'sw_reset',
                'otro',
            ]);

            $table->unsignedInteger('cantidad')->default(1);
            $table->string('reset_reason', 16)->nullable();
            $table->unsignedInteger('boot_count')->nullable();
            $table->string('detalle', 255)->nullable();

            $table->timestamps();

            $table->index(['dispositivo_id', 'fecha_utc']);
            $table->index('tipo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_sistema');
    }
};
