<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LoteSeccionApiTest extends TestCase
{
    use RefreshDatabase;

    private int $contador = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create(['rol' => 'admin']));
    }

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

    // ---------- Lotes ----------

    public function test_store_lote_crea_201(): void
    {
        $finca = $this->crearFinca();

        $this->postJson("/api/fincas/{$finca->id}/lotes", [
            'nombre' => 'Lote Nuevo',
            'codigo' => 'L-NUEVO',
            'area_total_ha' => 25.5,
        ])
            ->assertCreated()
            ->assertJsonPath('data.codigo', 'L-NUEVO')
            ->assertJsonPath('data.estado', 'activo')
            ->assertJsonPath('data.finca_id', $finca->id);
    }

    public function test_store_lote_con_codigo_repetido_en_la_misma_finca_da_422(): void
    {
        $finca = $this->crearFinca();
        $this->crearLote($finca, ['codigo' => 'L-01']);

        $this->postJson("/api/fincas/{$finca->id}/lotes", [
            'nombre' => 'Otro',
            'codigo' => 'L-01',
            'area_total_ha' => 10,
        ])->assertStatus(422)->assertJsonValidationErrors('codigo');
    }

    public function test_store_lote_con_mismo_codigo_en_otra_finca_se_permite(): void
    {
        $fincaA = $this->crearFinca();
        $fincaB = $this->crearFinca();
        $this->crearLote($fincaA, ['codigo' => 'L-01']);

        $this->postJson("/api/fincas/{$fincaB->id}/lotes", [
            'nombre' => 'Otro',
            'codigo' => 'L-01',
            'area_total_ha' => 10,
        ])->assertCreated();
    }

    public function test_store_lote_en_finca_inactiva_da_422(): void
    {
        $finca = $this->crearFinca(['estado' => 'inactiva']);

        $this->postJson("/api/fincas/{$finca->id}/lotes", [
            'nombre' => 'Lote',
            'codigo' => 'L-01',
            'area_total_ha' => 10,
        ])->assertStatus(422)->assertJsonValidationErrors('finca_id');
    }

    public function test_store_lote_en_finca_inexistente_da_404(): void
    {
        $this->postJson('/api/fincas/99999/lotes', [
            'nombre' => 'Lote',
            'codigo' => 'L-01',
            'area_total_ha' => 10,
        ])->assertNotFound();
    }

    public function test_store_lote_con_datos_invalidos_da_422(): void
    {
        $finca = $this->crearFinca();

        $this->postJson("/api/fincas/{$finca->id}/lotes", [
            'area_total_ha' => -5,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['nombre', 'codigo', 'area_total_ha']);
    }

    public function test_index_lotes_solo_muestra_activos_por_defecto(): void
    {
        $finca = $this->crearFinca();
        $this->crearLote($finca);
        $this->crearLote($finca, ['estado' => 'inactivo']);

        $this->getJson('/api/lotes')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/lotes?estado=todos')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/lotes?estado=raro')->assertStatus(422);
    }

    public function test_show_lote_y_404(): void
    {
        $lote = $this->crearLote($this->crearFinca());

        $this->getJson("/api/lotes/{$lote->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $lote->id);

        $this->getJson('/api/lotes/99999')->assertNotFound();
    }

    public function test_patch_lote_cambia_solo_lo_enviado(): void
    {
        $lote = $this->crearLote($this->crearFinca(), ['nombre' => 'Original']);

        $this->patchJson("/api/lotes/{$lote->id}", ['nombre' => 'Cambiado'])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Cambiado')
            ->assertJsonPath('data.codigo', $lote->codigo);
    }

    public function test_update_lote_no_permite_codigo_repetido_en_su_finca(): void
    {
        $finca = $this->crearFinca();
        $this->crearLote($finca, ['codigo' => 'L-01']);
        $otro = $this->crearLote($finca, ['codigo' => 'L-02']);

        $this->patchJson("/api/lotes/{$otro->id}", ['codigo' => 'L-01'])
            ->assertStatus(422);

        // conservar su propio código sí se puede
        $this->patchJson("/api/lotes/{$otro->id}", ['codigo' => 'L-02'])
            ->assertOk();
    }

    public function test_destroy_lote_es_eliminacion_logica(): void
    {
        $lote = $this->crearLote($this->crearFinca());
        $seccion = $this->crearSeccion($lote);

        $this->deleteJson("/api/lotes/{$lote->id}")->assertOk()->assertJsonStructure(['message']);

        $this->assertDatabaseHas('lotes', ['id' => $lote->id, 'estado' => 'inactivo']);
        // las secciones no se tocan
        $this->assertDatabaseHas('secciones', ['id' => $seccion->id, 'estado_utilizacion' => 'sin_utilizar']);
        $this->getJson("/api/lotes/{$lote->id}")->assertOk();
    }

    public function test_lotes_secciones_lista_las_del_lote(): void
    {
        $finca = $this->crearFinca();
        $lote = $this->crearLote($finca);
        $otro = $this->crearLote($finca);
        $this->crearSeccion($lote);
        $this->crearSeccion($lote);
        $this->crearSeccion($otro);

        $this->getJson("/api/lotes/{$lote->id}/secciones")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/lotes/99999/secciones')->assertNotFound();
    }

    // ---------- Secciones ----------

    public function test_store_seccion_crea_201_con_areas_en_cero(): void
    {
        $lote = $this->crearLote($this->crearFinca());

        $respuesta = $this->postJson('/api/secciones', [
            'lote_id' => $lote->id,
            'nombre' => 'Sección Nueva',
            'codigo' => 'S-NUEVA',
            'area_total_ha' => 12.5,
        ])
            ->assertCreated()
            ->assertJsonPath('data.estado_utilizacion', 'sin_utilizar')
            ->assertJsonPath('data.fecha_registro', now()->toDateString());

        $this->assertEquals(0, $respuesta->json('data.areas_ha.sembrada'));
        $this->assertEquals(0, $respuesta->json('data.areas_ha.preparada'));
    }

    public function test_store_seccion_con_lote_inexistente_da_422(): void
    {
        $this->postJson('/api/secciones', [
            'lote_id' => 99999,
            'nombre' => 'X',
            'codigo' => 'S-X',
            'area_total_ha' => 5,
        ])->assertStatus(422)->assertJsonValidationErrors('lote_id');
    }

    public function test_store_seccion_en_lote_inactivo_da_422(): void
    {
        $lote = $this->crearLote($this->crearFinca(), ['estado' => 'inactivo']);

        $this->postJson('/api/secciones', [
            'lote_id' => $lote->id,
            'nombre' => 'X',
            'codigo' => 'S-X',
            'area_total_ha' => 5,
        ])->assertStatus(422)->assertJsonValidationErrors('lote_id');
    }

    public function test_codigo_de_seccion_es_unico_por_lote(): void
    {
        $finca = $this->crearFinca();
        $loteA = $this->crearLote($finca);
        $loteB = $this->crearLote($finca);
        $this->crearSeccion($loteA, ['codigo' => 'S-01']);

        $this->postJson('/api/secciones', [
            'lote_id' => $loteA->id, 'nombre' => 'X', 'codigo' => 'S-01', 'area_total_ha' => 5,
        ])->assertStatus(422)->assertJsonValidationErrors('codigo');

        $this->postJson('/api/secciones', [
            'lote_id' => $loteB->id, 'nombre' => 'X', 'codigo' => 'S-01', 'area_total_ha' => 5,
        ])->assertCreated();
    }

    public function test_index_secciones_oculta_inactivas_por_defecto(): void
    {
        $lote = $this->crearLote($this->crearFinca());
        $this->crearSeccion($lote);
        $this->crearSeccion($lote, ['estado_utilizacion' => 'inactiva']);

        $this->getJson('/api/secciones')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/secciones?estado=todas')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_filtro_por_condicion_productiva(): void
    {
        $lote = $this->crearLote($this->crearFinca());
        $produccion = $this->crearSeccion($lote, [
            'area_sembrada_ha' => 5, 'estado_utilizacion' => 'en_produccion',
        ]);
        $preparada = $this->crearSeccion($lote, [
            'area_preparada_ha' => 4, 'estado_utilizacion' => 'en_preparacion',
        ]);
        $sinPreparar = $this->crearSeccion($lote, ['area_sin_preparar_ha' => 3]);
        $this->crearSeccion($lote);

        $this->getJson('/api/secciones?condicion=en_produccion')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $produccion->id);

        $this->getJson('/api/secciones?condicion=preparada')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $preparada->id);

        $this->getJson('/api/secciones?condicion=sin_preparar')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $sinPreparar->id);

        // las dos que quedan con estado_utilizacion = sin_utilizar
        $this->getJson('/api/secciones?condicion=sin_utilizar')
            ->assertOk()->assertJsonCount(2, 'data');

        $this->getJson('/api/secciones?condicion=cualquiera')->assertStatus(422);
    }

    public function test_show_seccion_y_404(): void
    {
        $seccion = $this->crearSeccion($this->crearLote($this->crearFinca()));

        $this->getJson("/api/secciones/{$seccion->id}")->assertOk();
        $this->getJson('/api/secciones/99999')->assertNotFound();
    }

    public function test_patch_seccion_actualiza_datos(): void
    {
        $seccion = $this->crearSeccion($this->crearLote($this->crearFinca()));

        $this->patchJson("/api/secciones/{$seccion->id}", ['nombre' => 'Renombrada'])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Renombrada');
    }

    public function test_no_se_puede_bajar_el_area_total_por_debajo_de_las_areas_clasificadas(): void
    {
        $seccion = $this->crearSeccion($this->crearLote($this->crearFinca()), [
            'area_total_ha' => 10,
            'area_sembrada_ha' => 6,
            'area_preparada_ha' => 2,
        ]);

        $this->patchJson("/api/secciones/{$seccion->id}", ['area_total_ha' => 7])
            ->assertStatus(422)->assertJsonValidationErrors('area_total_ha');

        // justo igual a la suma sí es válido
        $this->patchJson("/api/secciones/{$seccion->id}", ['area_total_ha' => 8])
            ->assertOk();
    }

    public function test_destroy_seccion_es_eliminacion_logica(): void
    {
        $seccion = $this->crearSeccion($this->crearLote($this->crearFinca()));

        $this->deleteJson("/api/secciones/{$seccion->id}")->assertOk();

        $this->assertDatabaseHas('secciones', [
            'id' => $seccion->id,
            'estado_utilizacion' => 'inactiva',
        ]);
        $this->getJson("/api/secciones/{$seccion->id}")->assertOk();
    }

    // ---------- Permisos ----------

    public function test_consulta_puede_leer_pero_no_crear(): void
    {
        $lote = $this->crearLote($this->crearFinca());
        Sanctum::actingAs(User::factory()->create(['rol' => 'consulta']));

        $this->getJson('/api/lotes')->assertOk();
        $this->getJson('/api/secciones')->assertOk();

        $this->postJson("/api/fincas/{$lote->finca_id}/lotes", [
            'nombre' => 'X', 'codigo' => 'L-X', 'area_total_ha' => 5,
        ])->assertForbidden();

        $this->postJson('/api/secciones', [
            'lote_id' => $lote->id, 'nombre' => 'X', 'codigo' => 'S-X', 'area_total_ha' => 5,
        ])->assertForbidden();
    }

    public function test_operador_puede_actualizar_pero_no_eliminar(): void
    {
        $lote = $this->crearLote($this->crearFinca());
        $seccion = $this->crearSeccion($lote);
        Sanctum::actingAs(User::factory()->create(['rol' => 'operador']));

        $this->patchJson("/api/lotes/{$lote->id}", ['nombre' => 'Op'])->assertOk();
        $this->deleteJson("/api/lotes/{$lote->id}")->assertForbidden();
        $this->deleteJson("/api/secciones/{$seccion->id}")->assertForbidden();
    }
}
