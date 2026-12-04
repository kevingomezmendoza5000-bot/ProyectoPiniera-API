<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE UNIQUE INDEX historial_etapas_unidad_vigente
            ON historial_etapas (unidad_productiva_id) WHERE fecha_fin IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX historial_etapas_unidad_vigente');
    }
};
