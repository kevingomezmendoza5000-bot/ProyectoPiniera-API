<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unidades_productivas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seccion_id')->constrained('secciones');
            $table->decimal('area_ha', 10, 2);
            $table->date('fecha_siembra');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unidades_productivas');
    }
};