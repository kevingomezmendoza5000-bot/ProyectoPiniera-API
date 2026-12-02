<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lote_id')->constrained('lotes');
            $table->string('codigo');
            $table->string('nombre');
            $table->decimal('area_total_ha', 10, 2);
            $table->string('estado_utilizacion')->default('sin_utilizar');
            $table->date('fecha_registro');

            // Distribución de áreas (la suma no puede superar area_total_ha;
            // esa regla se valida en la API)
            $table->decimal('area_sin_preparar_ha', 10, 2)->default(0);
            $table->decimal('area_preparada_ha', 10, 2)->default(0);
            $table->decimal('area_sembrada_ha', 10, 2)->default(0);
            $table->decimal('area_disponible_ha', 10, 2)->default(0);

            // El código de la sección es único dentro de su lote
            $table->unique(['lote_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secciones');
    }
};