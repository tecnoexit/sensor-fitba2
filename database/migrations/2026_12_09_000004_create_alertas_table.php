<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alertas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dispositivo_id')
                ->constrained('dispositivos')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->string('tipo', 32);
            $table->enum('severidad', ['info', 'warning', 'critical'])->default('warning');

            $table->string('titulo', 160);
            $table->text('mensaje');

            $table->decimal('valor', 8, 2)->nullable();
            $table->decimal('umbral', 8, 2)->nullable();

            $table->dateTime('fecha_utc');
            $table->boolean('resuelta')->default(false);
            $table->dateTime('resuelta_utc')->nullable();

            $table->timestamps();

            $table->index(['dispositivo_id', 'tipo', 'resuelta']);
            $table->index(['resuelta', 'fecha_utc']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas');
    }
};
