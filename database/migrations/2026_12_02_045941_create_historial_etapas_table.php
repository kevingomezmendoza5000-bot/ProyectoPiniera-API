<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historial_etapas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seccion_id')->constrained('secciones');
            $table->foreignId('unidad_productiva_id')->constrained('unidades_productivas');
            $table->foreignId('etapa_productiva_id')->constrained('etapas_productivas');
            $table->date('fecha_inicio');
            // Vacía mientras la etapa sea la actual de la unidad
            $table->date('fecha_fin')->nullable();
            $table->text('observaciones')->nullable();
            $table->string('estado')->default('activo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_etapas');
    }
};