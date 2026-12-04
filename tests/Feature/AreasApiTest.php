<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AreasApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create(['rol' => 'admin']));
    }

    private function crearSeccion(array $datos = []): Seccion
    {
        $finca = Finca::create([
            'nombre' => 'Finca de prueba',
            'codigo' => 'FIN-RF04',
            'ubicacion' => 'Pital, San Carlos',
            'area_total_ha' => 100,
            'estado' => 'activa',
            'fecha_registro' => '2026-01-15',
        ]);

        $lote = $finca->lotes()->create([
            'codigo' => 'L-RF04',
            'nombre' => 'Lote de prueba',
            'area_total_ha' => 50,
            'estado' => 'activo',
        ]);

        return $lote->secciones()->create(array_merge([
            'codigo' => 'S-RF04',
            'nombre' => 'Sección de prueba',
            'area_total_ha' => 10,
            'estado_utilizacion' => 'sin_utilizar',
            'fecha_registro' => '2026-01-20',
            'area_sin_preparar_ha' => 0,
            'area_preparada_ha' => 0,
            'area_sembrada_ha' => 0,
            'area_disponible_ha' => 0,
        ], $datos));
    }

    public function test_consultar_areas_de_una_seccion(): void
    {
        $seccion = $this->crearSeccion([
            'area_sembrada_ha' => 4,
            'area_preparada_ha' => 2,
            'estado_utilizacion' => 'en_produccion',
        ]);

        $this->getJson("/api/secciones/{$seccion->id}/areas")
            ->assertOk()
            ->assertJsonPath('data.seccion_id', $seccion->id)
            ->assertJsonPath('data.area_total_ha', 10)
            ->assertJsonPath('data.area_sembrada_ha', 4)
            ->assertJsonPath('data.area_preparada_ha', 2)
            ->assertJsonPath('data.estado_utilizacion', 'en_produccion');
    }

    public function test_actualizar_areas_correctamente(): void
    {
        $seccion = $this->crearSeccion();

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar_ha' => 1,
            'area_preparada_ha' => 2,
            'area_sembrada_ha' => 4,
            'area_disponible_ha' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('data.estado_utilizacion', 'en_produccion');

        $this->assertDatabaseHas('secciones', [
            'id' => $seccion->id,
            'area_sin_preparar_ha' => 1,
            'area_preparada_ha' => 2,
            'area_sembrada_ha' => 4,
            'area_disponible_ha' => 1,
            'estado_utilizacion' => 'en_produccion',
        ]);
    }

    public function test_rechazar_suma_superior_al_area_total(): void
    {
        $seccion = $this->crearSeccion([
            'area_sembrada_ha' => 6,
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_preparada_ha' => 5,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('areas');

        $this->assertDatabaseHas('secciones', [
            'id' => $seccion->id,
            'area_sembrada_ha' => 6,
            'area_preparada_ha' => 0,
        ]);
    }

    public function test_rechazar_areas_negativas(): void
    {
        $seccion = $this->crearSeccion();

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar_ha' => -1,
            'area_preparada_ha' => -2,
            'area_sembrada_ha' => -3,
            'area_disponible_ha' => -4,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'area_sin_preparar_ha',
                'area_preparada_ha',
                'area_sembrada_ha',
                'area_disponible_ha',
            ]);
    }

    public function test_permitir_suma_exactamente_igual_al_area_total(): void
    {
        $seccion = $this->crearSeccion();

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar_ha' => 1.25,
            'area_preparada_ha' => 2.35,
            'area_sembrada_ha' => 5.15,
            'area_disponible_ha' => 1.25,
        ])->assertOk();
    }

    public function test_patch_conserva_las_areas_no_enviadas(): void
    {
        $seccion = $this->crearSeccion([
            'area_sembrada_ha' => 4,
            'area_disponible_ha' => 2,
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_preparada_ha' => 3,
        ])
            ->assertOk()
            ->assertJsonPath('data.area_sembrada_ha', 4)
            ->assertJsonPath('data.area_disponible_ha', 2)
            ->assertJsonPath('data.area_preparada_ha', 3);
    }

    public function test_estado_en_preparacion(): void
    {
        $seccion = $this->crearSeccion();

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_preparada_ha' => 5,
        ])
            ->assertOk()
            ->assertJsonPath('data.estado_utilizacion', 'en_preparacion');
    }

    public function test_estado_sin_utilizar(): void
    {
        $seccion = $this->crearSeccion([
            'area_sembrada_ha' => 5,
            'estado_utilizacion' => 'en_produccion',
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sembrada_ha' => 0,
            'area_disponible_ha' => 5,
        ])
            ->assertOk()
            ->assertJsonPath('data.estado_utilizacion', 'sin_utilizar');
    }

    public function test_seccion_inexistente_devuelve_404(): void
    {
        $this->getJson('/api/secciones/99999/areas')
            ->assertNotFound();

        $this->patchJson('/api/secciones/99999/areas', [
            'area_sembrada_ha' => 2,
        ])->assertNotFound();
    }

    public function test_consulta_puede_leer_pero_no_actualizar_areas(): void
    {
        $seccion = $this->crearSeccion();

        Sanctum::actingAs(User::factory()->create([
            'rol' => 'consulta',
        ]));

        $this->getJson("/api/secciones/{$seccion->id}/areas")
            ->assertOk();

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sembrada_ha' => 2,
        ])->assertForbidden();
    }

    public function test_operador_puede_actualizar_areas(): void
    {
        $seccion = $this->crearSeccion();

        Sanctum::actingAs(User::factory()->create([
            'rol' => 'operador',
        ]));

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sembrada_ha' => 3,
        ])
            ->assertOk()
            ->assertJsonPath('data.estado_utilizacion', 'en_produccion');
    }

    public function test_no_actualizar_areas_de_seccion_inactiva(): void
    {
        $seccion = $this->crearSeccion([
            'estado_utilizacion' => 'inactiva',
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sembrada_ha' => 2,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('seccion');

        $this->assertDatabaseHas('secciones', [
            'id' => $seccion->id,
            'estado_utilizacion' => 'inactiva',
        ]);
    }

    // RF-04: Pruebas de resúmenes productivos

    public function test_resumen_lote_suma_las_areas_correctamente(): void
    {
        $seccion = $this->crearSeccion([
            'area_sin_preparar_ha' => 1,
            'area_preparada_ha' => 2,
            'area_sembrada_ha' => 4,
            'area_disponible_ha' => 3,
            'estado_utilizacion' => 'en_produccion',
        ]);

        $seccion->lote->secciones()->create([
            'codigo' => 'S-RF04-02',
            'nombre' => 'Segunda sección',
            'area_total_ha' => 10,
            'estado_utilizacion' => 'en_produccion',
            'fecha_registro' => '2026-01-20',
            'area_sin_preparar_ha' => 2,
            'area_preparada_ha' => 3,
            'area_sembrada_ha' => 3,
            'area_disponible_ha' => 2,
        ]);

        $this->getJson("/api/lotes/{$seccion->lote_id}/resumen")
            ->assertOk()
            ->assertJsonPath('data.cantidad_secciones', 2)
            ->assertJsonPath('data.secciones_en_produccion', 2)
            ->assertJsonPath('data.areas_ha.total_secciones', 20)
            ->assertJsonPath('data.areas_ha.sin_preparar', 3)
            ->assertJsonPath('data.areas_ha.preparada', 5)
            ->assertJsonPath('data.areas_ha.sembrada', 7)
            ->assertJsonPath('data.areas_ha.disponible', 5);
    }

    public function test_resumen_lote_excluye_secciones_inactivas(): void
    {
        $seccion = $this->crearSeccion([
            'area_sembrada_ha' => 4,
            'estado_utilizacion' => 'en_produccion',
        ]);

        $seccion->lote->secciones()->create([
            'codigo' => 'S-INACTIVA',
            'nombre' => 'Sección inactiva',
            'area_total_ha' => 10,
            'estado_utilizacion' => 'inactiva',
            'fecha_registro' => '2026-01-20',
            'area_sin_preparar_ha' => 0,
            'area_preparada_ha' => 0,
            'area_sembrada_ha' => 8,
            'area_disponible_ha' => 0,
        ]);

        $this->getJson("/api/lotes/{$seccion->lote_id}/resumen")
            ->assertOk()
            ->assertJsonPath('data.cantidad_secciones', 1)
            ->assertJsonPath('data.areas_ha.total_secciones', 10)
            ->assertJsonPath('data.areas_ha.sembrada', 4);
    }

    public function test_resumen_lote_inexistente_devuelve_404(): void
    {
        $this->getJson('/api/lotes/99999/resumen')
            ->assertNotFound();
    }

    public function test_resumen_lote_sin_secciones_devuelve_ceros(): void
    {
        $seccion = $this->crearSeccion();

        $lote = $seccion->lote;

        $seccion->delete();

        $this->getJson("/api/lotes/{$lote->id}/resumen")
            ->assertOk()
            ->assertJsonPath('data.cantidad_secciones', 0)
            ->assertJsonPath('data.secciones_en_produccion', 0)
            ->assertJsonPath('data.areas_ha.total_secciones', 0)
            ->assertJsonPath('data.areas_ha.sin_preparar', 0)
            ->assertJsonPath('data.areas_ha.preparada', 0)
            ->assertJsonPath('data.areas_ha.sembrada', 0)
            ->assertJsonPath('data.areas_ha.disponible', 0);
    }

    public function test_resumenes_reflejan_actualizacion_de_areas(): void
    {
        $seccion = $this->crearSeccion();

        $fincaId = $seccion->lote->finca_id;

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_sin_preparar_ha' => 1,
            'area_preparada_ha' => 2,
            'area_sembrada_ha' => 5,
            'area_disponible_ha' => 2,
        ])->assertOk();

        $this->getJson("/api/lotes/{$seccion->lote_id}/resumen")
            ->assertOk()
            ->assertJsonPath('data.areas_ha.sin_preparar', 1)
            ->assertJsonPath('data.areas_ha.preparada', 2)
            ->assertJsonPath('data.areas_ha.sembrada', 5)
            ->assertJsonPath('data.areas_ha.disponible', 2);

        $this->getJson("/api/fincas/{$fincaId}/resumen")
            ->assertOk()
            ->assertJsonPath('data.areas_ha.sin_preparar', 1)
            ->assertJsonPath('data.areas_ha.preparada', 2)
            ->assertJsonPath('data.areas_ha.sembrada', 5)
            ->assertJsonPath('data.areas_ha.disponible', 2);
    }
}
