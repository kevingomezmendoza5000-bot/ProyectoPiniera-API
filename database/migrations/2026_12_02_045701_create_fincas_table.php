<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fincas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('codigo')->unique();
            $table->string('ubicacion');
            $table->decimal('area_total_ha', 10, 2);
            $table->string('estado')->default('activa');
            $table->date('fecha_registro');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fincas');
    }
};