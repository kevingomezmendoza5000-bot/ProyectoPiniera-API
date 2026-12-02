<?php

namespace Database\Seeders;

use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\HistorialEtapa;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use Illuminate\Database\Seeder;

class EstructuraSeeder extends Seeder
{
    public function run(): void
    {
        $etapa = fn (string $nombre) => EtapaProductiva::where('nombre', $nombre)->value('id');

        $registrar = function (
            Seccion $seccion,
            UnidadProductiva $unidad,
            string $etapaNombre,
            string $inicio,
            ?string $fin,
            ?string $observaciones = null
        ) use ($etapa) {
            HistorialEtapa::create([
                'seccion_id' => $seccion->id,
                'unidad_productiva_id' => $unidad->id,
                'etapa_productiva_id' => $etapa($etapaNombre),
                'fecha_inicio' => $inicio,
                'fecha_fin' => $fin,
                'observaciones' => $observaciones,
                'estado' => $fin === null ? 'activo' : 'finalizado',
            ]);
        };

        // ---------------- Finca 1 ----------------
        $finca1 = Finca::create([
            'nombre' => 'Finca El Pinar',
            'codigo' => 'FIN-001',
            'ubicacion' => 'Pital, San Carlos, Alajuela',
            'area_total_ha' => 120.00,
            'estado' => 'activa',
            'fecha_registro' => '2026-01-15',
        ]);

        $lote11 = $finca1->lotes()->create([
            'codigo' => 'L-01',
            'nombre' => 'Lote Norte',
            'area_total_ha' => 50.00,
            'estado' => 'activo',
        ]);

        $lote12 = $finca1->lotes()->create([
            'codigo' => 'L-02',
            'nombre' => 'Lote Sur',
            'area_total_ha' => 40.00,
            'estado' => 'activo',
        ]);

        // Sección con dos siembras en fechas distintas (dos unidades productivas)
        $seccionA = $lote11->secciones()->create([
            'codigo' => 'S-01',
            'nombre' => 'Sección A',
            'area_total_ha' => 20.00,
            'estado_utilizacion' => 'en_produccion',
            'fecha_registro' => '2026-01-20',
            'area_sin_preparar_ha' => 0,
            'area_preparada_ha' => 0,
            'area_sembrada_ha' => 20.00,
            'area_disponible_ha' => 0,
        ]);

        $unidad1 = $seccionA->unidadesProductivas()->create([
            'area_ha' => 12.00,
            'fecha_siembra' => '2026-03-10',
        ]);
        $registrar($seccionA, $unidad1, 'Siembra', '2026-03-10', '2026-03-12');
        $registrar($seccionA, $unidad1, 'Desarrollo vegetativo', '2026-03-13', null);

        $unidad2 = $seccionA->unidadesProductivas()->create([
            'area_ha' => 8.00,
            'fecha_siembra' => '2026-05-20',
        ]);
        $registrar($seccionA, $unidad2, 'Siembra', '2026-05-20', '2026-05-22');
        $registrar($seccionA, $unidad2, 'Desarrollo vegetativo', '2026-05-23', null);

        // Sección parcialmente sembrada
        $seccionB = $lote11->secciones()->create([
            'codigo' => 'S-02',
            'nombre' => 'Sección B',
            'area_total_ha' => 15.00,
            'estado_utilizacion' => 'en_produccion',
            'fecha_registro' => '2026-01-20',
            'area_sin_preparar_ha' => 3.00,
            'area_preparada_ha' => 5.00,
            'area_sembrada_ha' => 7.00,
            'area_disponible_ha' => 0,
        ]);

        $unidad3 = $seccionB->unidadesProductivas()->create([
            'area_ha' => 7.00,
            'fecha_siembra' => '2026-04-02',
        ]);
        $registrar($seccionB, $unidad3, 'Siembra', '2026-04-02', '2026-04-04');
        $registrar($seccionB, $unidad3, 'Desarrollo vegetativo', '2026-04-05', '2026-09-30');
        $registrar($seccionB, $unidad3, 'Inducción floral', '2026-10-01', null, 'Aplicación de inductor floral');

        // Sección preparada, sin sembrar (no aparece "en producción")
        $lote11->secciones()->create([
            'codigo' => 'S-03',
            'nombre' => 'Sección C',
            'area_total_ha' => 15.00,
            'estado_utilizacion' => 'en_preparacion',
            'fecha_registro' => '2026-01-20',
            'area_sin_preparar_ha' => 0,
            'area_preparada_ha' => 10.00,
            'area_sembrada_ha' => 0,
            'area_disponible_ha' => 5.00,
        ]);

        // Secciones sin utilizar
        $lote12->secciones()->create([
            'codigo' => 'S-01',
            'nombre' => 'Sección A',
            'area_total_ha' => 25.00,
            'estado_utilizacion' => 'sin_utilizar',
            'fecha_registro' => '2026-01-22',
            'area_sin_preparar_ha' => 25.00,
            'area_preparada_ha' => 0,
            'area_sembrada_ha' => 0,
            'area_disponible_ha' => 0,
        ]);

        $lote12->secciones()->create([
            'codigo' => 'S-02',
            'nombre' => 'Sección B',
            'area_total_ha' => 15.00,
            'estado_utilizacion' => 'sin_utilizar',
            'fecha_registro' => '2026-01-22',
            'area_sin_preparar_ha' => 0,
            'area_preparada_ha' => 0,
            'area_sembrada_ha' => 0,
            'area_disponible_ha' => 15.00,
        ]);

        // ---------------- Finca 2 ----------------
        $finca2 = Finca::create([
            'nombre' => 'Finca La Esperanza',
            'codigo' => 'FIN-002',
            'ubicacion' => 'Guápiles, Pococí, Limón',
            'area_total_ha' => 80.00,
            'estado' => 'activa',
            'fecha_registro' => '2026-02-01',
        ]);

        // Mismo código de lote que en la finca 1: es válido porque es único por finca
        $lote21 = $finca2->lotes()->create([
            'codigo' => 'L-01',
            'nombre' => 'Lote Principal',
            'area_total_ha' => 45.00,
            'estado' => 'activo',
        ]);

        $lote22 = $finca2->lotes()->create([
            'codigo' => 'L-02',
            'nombre' => 'Lote Río',
            'area_total_ha' => 30.00,
            'estado' => 'activo',
        ]);

        $seccionD = $lote21->secciones()->create([
            'codigo' => 'S-01',
            'nombre' => 'Sección A',
            'area_total_ha' => 30.00,
            'estado_utilizacion' => 'en_produccion',
            'fecha_registro' => '2026-02-05',
            'area_sin_preparar_ha' => 0,
            'area_preparada_ha' => 0,
            'area_sembrada_ha' => 30.00,
            'area_disponible_ha' => 0,
        ]);

        $unidad4 = $seccionD->unidadesProductivas()->create([
            'area_ha' => 30.00,
            'fecha_siembra' => '2026-02-14',
        ]);
        $registrar($seccionD, $unidad4, 'Siembra', '2026-02-14', '2026-02-16');
        $registrar($seccionD, $unidad4, 'Desarrollo vegetativo', '2026-02-17', '2026-08-31');
        $registrar($seccionD, $unidad4, 'Inducción floral', '2026-09-01', '2026-09-20');
        $registrar($seccionD, $unidad4, 'Floración', '2026-09-21', null);

        $lote21->secciones()->create([
            'codigo' => 'S-02',
            'nombre' => 'Sección B',
            'area_total_ha' => 15.00,
            'estado_utilizacion' => 'en_preparacion',
            'fecha_registro' => '2026-02-05',
            'area_sin_preparar_ha' => 5.00,
            'area_preparada_ha' => 10.00,
            'area_sembrada_ha' => 0,
            'area_disponible_ha' => 0,
        ]);

        $lote22->secciones()->create([
            'codigo' => 'S-01',
            'nombre' => 'Sección A',
            'area_total_ha' => 30.00,
            'estado_utilizacion' => 'sin_utilizar',
            'fecha_registro' => '2026-02-08',
            'area_sin_preparar_ha' => 30.00,
            'area_preparada_ha' => 0,
            'area_sembrada_ha' => 0,
            'area_disponible_ha' => 0,
        ]);
    }
}
