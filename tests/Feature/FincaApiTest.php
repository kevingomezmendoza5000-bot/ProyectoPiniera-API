<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FincaApiTest extends TestCase
{
    use RefreshDatabase;

    private int $contador = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(
            User::factory()->create(['rol' => 'admin'])
        );
    }

    // ---------- Ayudas para crear datos de prueba ----------

    private function crearFinca(array $datos = []): Finca
    {
        $this->contador++;

        return Finca::create(array_merge([
            'nombre' => "Finca {$this->contador}",
            'codigo' => "FIN-T{$this->contador}",
            'ubicacion' => 'Pital, San Carlos',
            'area_total_ha' => 100,
            'estado' => 'activa',
            'fecha_registro' => '2026-01-15',
        ], $datos));
    }

    private function crearLote(Finca $finca, array $datos = []): Lote
    {
        $this->contador++;

        return $finca->lotes()->create(array_merge([
            'codigo' => "L-T{$this->contador}",
            'nombre' => "Lote {$this->contador}",
            'area_total_ha' => 50,
            'estado' => 'activo',
        ], $datos));
    }

    private function crearSeccion(Lote $lote, array $datos = []): Seccion
    {
        $this->contador++;

        return $lote->secciones()->create(array_merge([
            'codigo' => "S-T{$this->contador}",
            'nombre' => "Seccion {$this->contador}",
            'area_total_ha' => 10,
            'estado_utilizacion' => 'sin_utilizar',
            'fecha_registro' => '2026-01-20',
            'area_sin_preparar_ha' => 0,
            'area_preparada_ha' => 0,
            'area_sembrada_ha' => 0,
            'area_disponible_ha' => 0,
        ], $datos));
    }

    // ---------- GET /api/fincas ----------

    public function test_index_lista_solo_fincas_activas_por_defecto(): void
    {
        $activa = $this->crearFinca();
        $inactiva = $this->crearFinca(['estado' => 'inactiva']);

        $respuesta = $this->getJson('/api/fincas')->assertOk();

        $ids = collect($respuesta->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($activa->id));
        $this->assertFalse($ids->contains($inactiva->id));
    }

    public function test_index_con_estado_todas_incluye_las_inactivas(): void
    {
        $activa = $this->crearFinca();
        $inactiva = $this->crearFinca(['estado' => 'inactiva']);

        $respuesta = $this->getJson('/api/fincas?estado=todas')->assertOk();

        $ids = collect($respuesta->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($activa->id));
        $this->assertTrue($ids->contains($inactiva->id));
    }

    public function test_index_rechaza_un_estado_invalido(): void
    {
        $this->getJson('/api/fincas?estado=cualquiera')
            ->assertStatus(422)
            ->assertJsonValidationErrors('estado');
    }

    // ---------- POST /api/fincas ----------

    public function test_store_crea_una_finca_con_estado_y_fecha_por_defecto(): void
    {
        $respuesta = $this->postJson('/api/fincas', [
            'nombre' => 'Finca Nueva',
            'codigo' => 'FIN-NUEVA',
            'ubicacion' => 'Sarapiquí, Heredia',
            'area_total_ha' => 60,
        ])->assertCreated();

        $respuesta->assertJsonPath('data.nombre', 'Finca Nueva');
        $respuesta->assertJsonPath('data.estado', 'activa');
        $respuesta->assertJsonPath('data.fecha_registro', now()->toDateString());
        $this->assertEquals(60, $respuesta->json('data.area_total_ha'));

        $this->assertDatabaseHas('fincas', ['codigo' => 'FIN-NUEVA', 'estado' => 'activa']);
    }

    public function test_store_valida_los_campos_obligatorios(): void
    {
        $this->postJson('/api/fincas', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nombre', 'codigo', 'ubicacion', 'area_total_ha']);
    }

    public function test_store_rechaza_un_codigo_repetido(): void
    {
        $existente = $this->crearFinca();

        $this->postJson('/api/fincas', [
            'nombre' => 'Repetida',
            'codigo' => $existente->codigo,
            'ubicacion' => 'X',
            'area_total_ha' => 10,
        ])->assertStatus(422)->assertJsonValidationErrors('codigo');
    }

    public function test_store_rechaza_un_area_cero_o_negativa(): void
    {
        foreach ([0, -5] as $area) {
            $this->postJson('/api/fincas', [
                'nombre' => 'Area invalida',
                'codigo' => "FIN-AREA-{$area}",
                'ubicacion' => 'X',
                'area_total_ha' => $area,
            ])->assertStatus(422)->assertJsonValidationErrors('area_total_ha');
        }
    }

    public function test_store_rechaza_un_estado_invalido(): void
    {
        $this->postJson('/api/fincas', [
            'nombre' => 'Estado invalido',
            'codigo' => 'FIN-EST',
            'ubicacion' => 'X',
            'area_total_ha' => 10,
            'estado' => 'cerrada',
        ])->assertStatus(422)->assertJsonValidationErrors('estado');
    }

    // ---------- GET /api/fincas/{id} ----------

    public function test_show_devuelve_la_finca(): void
    {
        $finca = $this->crearFinca(['nombre' => 'Finca El Pinar']);

        $this->getJson("/api/fincas/{$finca->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $finca->id)
            ->assertJsonPath('data.nombre', 'Finca El Pinar');
    }

    public function test_show_de_una_finca_inexistente_devuelve_404_con_mensaje(): void
    {
        $this->getJson('/api/fincas/999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Recurso no encontrado']);
    }

    public function test_show_permite_consultar_una_finca_inactiva(): void
    {
        $finca = $this->crearFinca(['estado' => 'inactiva']);

        $this->getJson("/api/fincas/{$finca->id}")
            ->assertOk()
            ->assertJsonPath('data.estado', 'inactiva');
    }

    // ---------- PUT / PATCH /api/fincas/{id} ----------

    public function test_patch_actualiza_solo_los_campos_enviados(): void
    {
        $finca = $this->crearFinca(['nombre' => 'Original', 'ubicacion' => 'Pital']);

        $this->patchJson("/api/fincas/{$finca->id}", ['nombre' => 'Renombrada'])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Renombrada')
            ->assertJsonPath('data.ubicacion', 'Pital');

        $this->assertDatabaseHas('fincas', ['id' => $finca->id, 'nombre' => 'Renombrada']);
    }

    public function test_put_acepta_el_mismo_codigo_de_la_finca(): void
    {
        $finca = $this->crearFinca();

        $this->putJson("/api/fincas/{$finca->id}", [
            'nombre' => 'Actualizada',
            'codigo' => $finca->codigo,
            'ubicacion' => 'Guápiles',
            'area_total_ha' => 75,
        ])->assertOk()->assertJsonPath('data.nombre', 'Actualizada');
    }

    public function test_update_rechaza_el_codigo_de_otra_finca(): void
    {
        $finca = $this->crearFinca();
        $otra = $this->crearFinca();

        $this->patchJson("/api/fincas/{$finca->id}", ['codigo' => $otra->codigo])
            ->assertStatus(422)
            ->assertJsonValidationErrors('codigo');
    }

    // ---------- DELETE /api/fincas/{id} ----------

    public function test_destroy_hace_eliminacion_logica_sin_borrar_la_fila(): void
    {
        $finca = $this->crearFinca();

        $this->deleteJson("/api/fincas/{$finca->id}")
            ->assertOk()
            ->assertJsonStructure(['message']);

        // La fila sigue existiendo, pero queda inactiva
        $this->assertDatabaseHas('fincas', ['id' => $finca->id, 'estado' => 'inactiva']);
    }

    // ---------- GET /api/fincas/{id}/lotes ----------

    public function test_lotes_lista_solo_los_lotes_activos_por_defecto(): void
    {
        $finca = $this->crearFinca();
        $activo = $this->crearLote($finca);
        $inactivo = $this->crearLote($finca, ['estado' => 'inactivo']);

        $ids = collect($this->getJson("/api/fincas/{$finca->id}/lotes")->assertOk()->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($activo->id));
        $this->assertFalse($ids->contains($inactivo->id));

        $todos = collect($this->getJson("/api/fincas/{$finca->id}/lotes?estado=todos")->json('data'))->pluck('id');
        $this->assertTrue($todos->contains($inactivo->id));
    }

    public function test_lotes_de_una_finca_inexistente_devuelve_404(): void
    {
        $this->getJson('/api/fincas/999999/lotes')->assertNotFound();
    }

    // ---------- GET /api/fincas/{id}/resumen ----------

    public function test_resumen_suma_las_areas_de_las_secciones(): void
    {
        $finca = $this->crearFinca();
        $lote = $this->crearLote($finca);

        // Sección en producción: 5 + 5 + 6 + 4 = 20
        $this->crearSeccion($lote, [
            'area_total_ha' => 20,
            'estado_utilizacion' => 'en_produccion',
            'area_sin_preparar_ha' => 5,
            'area_preparada_ha' => 5,
            'area_sembrada_ha' => 6,
            'area_disponible_ha' => 4,
        ]);

        // Sección sin sembrar: 10
        $this->crearSeccion($lote, [
            'area_total_ha' => 10,
            'area_sin_preparar_ha' => 10,
        ]);

        // Sección inactiva: no debe contarse
        $this->crearSeccion($lote, [
            'area_total_ha' => 50,
            'estado_utilizacion' => 'inactiva',
            'area_sembrada_ha' => 50,
        ]);

        $respuesta = $this->getJson("/api/fincas/{$finca->id}/resumen")->assertOk();

        $respuesta->assertJsonPath('data.finca.id', $finca->id);
        $respuesta->assertJsonPath('data.cantidad_lotes', 1);
        $respuesta->assertJsonPath('data.cantidad_secciones', 2);
        $respuesta->assertJsonPath('data.secciones_en_produccion', 1);

        $this->assertEquals(30, $respuesta->json('data.areas_ha.total_secciones'));
        $this->assertEquals(15, $respuesta->json('data.areas_ha.sin_preparar'));
        $this->assertEquals(5, $respuesta->json('data.areas_ha.preparada'));
        $this->assertEquals(6, $respuesta->json('data.areas_ha.sembrada'));
        $this->assertEquals(4, $respuesta->json('data.areas_ha.disponible'));
    }

    public function test_resumen_ignora_los_lotes_inactivos(): void
    {
        $finca = $this->crearFinca();
        $this->crearLote($finca);
        $inactivo = $this->crearLote($finca, ['estado' => 'inactivo']);
        $this->crearSeccion($inactivo, ['area_total_ha' => 40, 'area_sembrada_ha' => 40]);

        $respuesta = $this->getJson("/api/fincas/{$finca->id}/resumen")->assertOk();

        $respuesta->assertJsonPath('data.cantidad_lotes', 1);
        $respuesta->assertJsonPath('data.cantidad_secciones', 0);
        $this->assertEquals(0, $respuesta->json('data.areas_ha.sembrada'));
    }

    public function test_resumen_de_una_finca_inexistente_devuelve_404(): void
    {
        $this->getJson('/api/fincas/999999/resumen')->assertNotFound();
    }
}
