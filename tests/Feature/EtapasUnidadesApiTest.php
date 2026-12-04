<?php

namespace Tests\Feature;

use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\HistorialEtapa;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EtapasUnidadesApiTest extends TestCase
{
    use RefreshDatabase;

    private int $contador = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create(['rol' => 'admin']));
    }

    // ---------- Ayudas para crear datos de prueba ----------

    private function crearEtapa(?string $nombre = null): EtapaProductiva
    {
        $this->contador++;

        return EtapaProductiva::create(['nombre' => $nombre ?? "Etapa T{$this->contador}"]);
    }

    private function crearSeccion(array $datos = []): Seccion
    {
        $this->contador++;

        $finca = Finca::create([
            'nombre' => "Finca {$this->contador}",
            'codigo' => "FIN-T{$this->contador}",
            'ubicacion' => 'Pital, San Carlos',
            'area_total_ha' => 100,
            'estado' => 'activa',
            'fecha_registro' => '2026-01-15',
        ]);

        $lote = $finca->lotes()->create([
            'codigo' => "L-T{$this->contador}",
            'nombre' => "Lote {$this->contador}",
            'area_total_ha' => 50,
            'estado' => 'activo',
        ]);

        return $lote->secciones()->create(array_merge([
            'codigo' => "S-T{$this->contador}",
            'nombre' => "Seccion {$this->contador}",
            'area_total_ha' => 10,
            'estado_utilizacion' => 'en_produccion',
            'fecha_registro' => '2026-01-20',
            'area_sin_preparar_ha' => 0,
            'area_preparada_ha' => 0,
            'area_sembrada_ha' => 10,
            'area_disponible_ha' => 0,
        ], $datos));
    }

    private function crearUnidad(?Seccion $seccion = null, float $area = 3): UnidadProductiva
    {
        $seccion ??= $this->crearSeccion();

        return $seccion->unidadesProductivas()->create([
            'area_ha' => $area,
            'fecha_siembra' => '2026-01-15',
        ]);
    }

    private function crearHistorial(UnidadProductiva $unidad, EtapaProductiva $etapa, array $datos = []): HistorialEtapa
    {
        return HistorialEtapa::create(array_merge([
            'seccion_id' => $unidad->seccion_id,
            'unidad_productiva_id' => $unidad->id,
            'etapa_productiva_id' => $etapa->id,
            'fecha_inicio' => '2026-02-01',
            'fecha_fin' => null,
            'observaciones' => null,
            'estado' => 'activo',
        ], $datos));
    }

    // ---------- Catálogo de etapas ----------

    public function test_index_lista_el_catalogo_de_etapas(): void
    {
        $etapa = $this->crearEtapa('Siembra');

        $respuesta = $this->getJson('/api/etapas-productivas')->assertOk();

        $this->assertTrue(collect($respuesta->json('data'))->pluck('id')->contains($etapa->id));
    }

    public function test_store_crea_una_etapa(): void
    {
        $this->postJson('/api/etapas-productivas', ['nombre' => 'Cosecha final'])
            ->assertCreated()
            ->assertJsonPath('data.nombre', 'Cosecha final');

        $this->assertDatabaseHas('etapas_productivas', ['nombre' => 'Cosecha final']);
    }

    public function test_store_valida_que_el_nombre_sea_obligatorio(): void
    {
        $this->postJson('/api/etapas-productivas', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nombre');
    }

    public function test_store_rechaza_un_nombre_repetido(): void
    {
        $etapa = $this->crearEtapa();

        $this->postJson('/api/etapas-productivas', ['nombre' => $etapa->nombre])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nombre');
    }

    public function test_patch_actualiza_el_nombre_de_la_etapa(): void
    {
        $etapa = $this->crearEtapa();

        $this->patchJson("/api/etapas-productivas/{$etapa->id}", ['nombre' => 'Renombrada'])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Renombrada');
    }

    public function test_update_acepta_el_mismo_nombre_y_rechaza_el_de_otra_etapa(): void
    {
        $etapa = $this->crearEtapa();
        $otra = $this->crearEtapa();

        $this->putJson("/api/etapas-productivas/{$etapa->id}", ['nombre' => $etapa->nombre])->assertOk();

        $this->patchJson("/api/etapas-productivas/{$etapa->id}", ['nombre' => $otra->nombre])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nombre');
    }

    public function test_update_de_una_etapa_inexistente_devuelve_404(): void
    {
        $this->patchJson('/api/etapas-productivas/999999', ['nombre' => 'X'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Recurso no encontrado']);
    }

    // ---------- Unidades productivas ----------

    public function test_store_crea_una_unidad_productiva(): void
    {
        $seccion = $this->crearSeccion();

        $this->postJson('/api/unidades-productivas', [
            'seccion_id' => $seccion->id,
            'area_ha' => 4,
            'fecha_siembra' => '2026-01-15',
        ])->assertCreated()
            ->assertJsonPath('data.seccion_id', $seccion->id)
            ->assertJsonPath('data.fecha_siembra', '2026-01-15');

        $this->assertDatabaseHas('unidades_productivas', ['seccion_id' => $seccion->id]);
    }

    public function test_store_unidad_valida_los_campos_obligatorios(): void
    {
        $this->postJson('/api/unidades-productivas', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['seccion_id', 'area_ha', 'fecha_siembra']);
    }

    public function test_store_unidad_rechaza_una_seccion_inexistente(): void
    {
        $this->postJson('/api/unidades-productivas', [
            'seccion_id' => 999999,
            'area_ha' => 1,
            'fecha_siembra' => '2026-01-15',
        ])->assertStatus(422)->assertJsonValidationErrors('seccion_id');
    }

    public function test_store_unidad_rechaza_un_area_cero(): void
    {
        $seccion = $this->crearSeccion();

        $this->postJson('/api/unidades-productivas', [
            'seccion_id' => $seccion->id,
            'area_ha' => 0,
            'fecha_siembra' => '2026-01-15',
        ])->assertStatus(422)->assertJsonValidationErrors('area_ha');
    }

    public function test_store_unidad_rechaza_una_seccion_sin_area_sembrada(): void
    {
        $seccion = $this->crearSeccion([
            'estado_utilizacion' => 'sin_utilizar',
            'area_sembrada_ha' => 0,
        ]);

        $this->postJson('/api/unidades-productivas', [
            'seccion_id' => $seccion->id,
            'area_ha' => 1,
            'fecha_siembra' => '2026-01-15',
        ])->assertStatus(422)->assertJsonValidationErrors('seccion_id');
    }

    public function test_store_unidad_rechaza_una_seccion_inactiva(): void
    {
        $seccion = $this->crearSeccion(['estado_utilizacion' => 'inactiva']);

        $this->postJson('/api/unidades-productivas', [
            'seccion_id' => $seccion->id,
            'area_ha' => 1,
            'fecha_siembra' => '2026-01-15',
        ])->assertStatus(422)->assertJsonValidationErrors('seccion_id');
    }

    public function test_store_unidad_rechaza_una_suma_mayor_al_area_sembrada(): void
    {
        $seccion = $this->crearSeccion(['area_sembrada_ha' => 5]);
        $this->crearUnidad($seccion, 3);

        $this->postJson('/api/unidades-productivas', [
            'seccion_id' => $seccion->id,
            'area_ha' => 2.5,
            'fecha_siembra' => '2026-01-15',
        ])->assertStatus(422)->assertJsonValidationErrors('area_ha');
    }

    public function test_store_unidad_acepta_una_suma_exactamente_igual_al_area_sembrada(): void
    {
        $seccion = $this->crearSeccion(['area_sembrada_ha' => 5]);
        $this->crearUnidad($seccion, 3);

        $this->postJson('/api/unidades-productivas', [
            'seccion_id' => $seccion->id,
            'area_ha' => 2,
            'fecha_siembra' => '2026-01-15',
        ])->assertCreated();
    }

    public function test_store_unidad_redondea_a_dos_decimales_en_la_suma(): void
    {
        // Caso típico 0.1 + 0.2 = 0.30000000000000004 en coma flotante
        $seccion = $this->crearSeccion(['area_total_ha' => 1, 'area_sembrada_ha' => 0.3]);
        $this->crearUnidad($seccion, 0.1);

        $this->postJson('/api/unidades-productivas', [
            'seccion_id' => $seccion->id,
            'area_ha' => 0.2,
            'fecha_siembra' => '2026-01-15',
        ])->assertCreated();
    }

    // ---------- Cambio de etapa ----------

    public function test_primer_cambio_de_etapa_abre_un_registro_vigente(): void
    {
        $unidad = $this->crearUnidad();
        $etapa = $this->crearEtapa();

        $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'etapa_productiva_id' => $etapa->id,
            'fecha_inicio' => '2026-02-01',
            'observaciones' => 'Inicio',
        ])->assertOk()
            ->assertJsonPath('data.estado', 'activo')
            ->assertJsonPath('data.fecha_fin', null)
            ->assertJsonPath('data.observaciones', 'Inicio');

        $this->assertDatabaseHas('historial_etapas', [
            'unidad_productiva_id' => $unidad->id,
            'etapa_productiva_id' => $etapa->id,
            'fecha_fin' => null,
        ]);
    }

    public function test_el_seccion_id_del_historial_sale_de_la_unidad_y_no_del_cliente(): void
    {
        $unidad = $this->crearUnidad();
        $etapa = $this->crearEtapa();

        $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'seccion_id' => 999999,
            'etapa_productiva_id' => $etapa->id,
            'fecha_inicio' => '2026-02-01',
        ])->assertOk()->assertJsonPath('data.seccion_id', $unidad->seccion_id);
    }

    public function test_el_cambio_cierra_la_etapa_anterior_y_deja_una_sola_vigente(): void
    {
        $unidad = $this->crearUnidad();
        $primera = $this->crearEtapa();
        $segunda = $this->crearEtapa();

        $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'etapa_productiva_id' => $primera->id,
            'fecha_inicio' => '2026-02-01',
        ])->assertOk();

        $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'etapa_productiva_id' => $segunda->id,
            'fecha_inicio' => '2026-03-01',
        ])->assertOk();

        $this->assertDatabaseHas('historial_etapas', [
            'unidad_productiva_id' => $unidad->id,
            'etapa_productiva_id' => $primera->id,
            'fecha_fin' => '2026-03-01',
            'estado' => 'finalizado',
        ]);

        $vigentes = HistorialEtapa::where('unidad_productiva_id', $unidad->id)
            ->whereNull('fecha_fin')
            ->get();

        $this->assertCount(1, $vigentes);
        $this->assertSame($segunda->id, $vigentes->first()->etapa_productiva_id);
    }

    public function test_cambio_rechaza_una_fecha_anterior_y_no_modifica_nada(): void
    {
        $unidad = $this->crearUnidad();
        $primera = $this->crearEtapa();
        $segunda = $this->crearEtapa();
        $this->crearHistorial($unidad, $primera, ['fecha_inicio' => '2026-03-01']);

        $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'etapa_productiva_id' => $segunda->id,
            'fecha_inicio' => '2026-02-01',
        ])->assertStatus(422)->assertJsonValidationErrors('fecha_inicio');

        // La etapa vigente sigue intacta y no se creó otro registro
        $this->assertDatabaseHas('historial_etapas', [
            'unidad_productiva_id' => $unidad->id,
            'etapa_productiva_id' => $primera->id,
            'fecha_fin' => null,
            'estado' => 'activo',
        ]);
        $this->assertSame(1, HistorialEtapa::where('unidad_productiva_id', $unidad->id)->count());
    }

    public function test_cambio_rechaza_la_misma_etapa_vigente(): void
    {
        $unidad = $this->crearUnidad();
        $etapa = $this->crearEtapa();
        $this->crearHistorial($unidad, $etapa);

        $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'etapa_productiva_id' => $etapa->id,
            'fecha_inicio' => '2026-04-01',
        ])->assertStatus(422)->assertJsonValidationErrors('etapa_productiva_id');
    }

    public function test_cambio_rechaza_una_etapa_inexistente(): void
    {
        $unidad = $this->crearUnidad();

        $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'etapa_productiva_id' => 999999,
            'fecha_inicio' => '2026-04-01',
        ])->assertStatus(422)->assertJsonValidationErrors('etapa_productiva_id');
    }

    public function test_cambio_de_una_unidad_inexistente_devuelve_404(): void
    {
        $etapa = $this->crearEtapa();

        $this->patchJson('/api/unidades-productivas/999999/etapa', [
            'etapa_productiva_id' => $etapa->id,
            'fecha_inicio' => '2026-04-01',
        ])->assertNotFound();
    }

    // ---------- Historial y etapa actual ----------

    public function test_historial_de_la_unidad_viene_en_orden_cronologico(): void
    {
        $unidad = $this->crearUnidad();
        $primera = $this->crearEtapa();
        $segunda = $this->crearEtapa();
        $this->crearHistorial($unidad, $segunda, ['fecha_inicio' => '2026-03-01']);
        $this->crearHistorial($unidad, $primera, [
            'fecha_inicio' => '2026-02-01',
            'fecha_fin' => '2026-03-01',
            'estado' => 'finalizado',
        ]);

        $datos = $this->getJson("/api/unidades-productivas/{$unidad->id}/historial")
            ->assertOk()
            ->json('data');

        $this->assertCount(2, $datos);
        $this->assertSame($primera->id, $datos[0]['etapa_productiva_id']);
        $this->assertSame($primera->nombre, $datos[0]['etapa']);
        $this->assertSame($segunda->id, $datos[1]['etapa_productiva_id']);
    }

    public function test_etapa_actual_de_la_unidad_es_el_registro_sin_fecha_fin(): void
    {
        $unidad = $this->crearUnidad();
        $primera = $this->crearEtapa();
        $segunda = $this->crearEtapa();
        $this->crearHistorial($unidad, $primera, [
            'fecha_fin' => '2026-03-01',
            'estado' => 'finalizado',
        ]);
        $this->crearHistorial($unidad, $segunda, ['fecha_inicio' => '2026-03-01']);

        $this->getJson("/api/unidades-productivas/{$unidad->id}/etapa-actual")
            ->assertOk()
            ->assertJsonPath('data.etapa_productiva_id', $segunda->id)
            ->assertJsonPath('data.fecha_fin', null);
    }

    public function test_etapa_actual_de_una_unidad_sin_etapa_devuelve_data_nula(): void
    {
        $unidad = $this->crearUnidad();

        $this->getJson("/api/unidades-productivas/{$unidad->id}/etapa-actual")
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_etapa_actual_de_la_seccion_trae_una_por_unidad(): void
    {
        $seccion = $this->crearSeccion();
        $u1 = $this->crearUnidad($seccion, 3);
        $u2 = $this->crearUnidad($seccion, 4);
        $e1 = $this->crearEtapa();
        $e2 = $this->crearEtapa();
        $this->crearHistorial($u1, $e1);
        $this->crearHistorial($u2, $e2);

        $datos = $this->getJson("/api/secciones/{$seccion->id}/etapa-actual")
            ->assertOk()
            ->json('data');

        $this->assertCount(2, $datos);
        $this->assertEqualsCanonicalizing(
            [$e1->id, $e2->id],
            collect($datos)->pluck('etapa_productiva_id')->all()
        );
    }

    public function test_historial_de_la_seccion_incluye_todas_sus_unidades(): void
    {
        $seccion = $this->crearSeccion();
        $u1 = $this->crearUnidad($seccion, 3);
        $u2 = $this->crearUnidad($seccion, 4);
        $etapa = $this->crearEtapa();
        $this->crearHistorial($u1, $etapa);
        $this->crearHistorial($u2, $etapa);

        $this->getJson("/api/secciones/{$seccion->id}/historial")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_secciones_en_una_etapa_solo_cuenta_las_vigentes(): void
    {
        $etapa = $this->crearEtapa();
        $otra = $this->crearEtapa();

        $enEtapa = $this->crearUnidad();
        $this->crearHistorial($enEtapa, $etapa);

        $yaTermino = $this->crearUnidad();
        $this->crearHistorial($yaTermino, $etapa, [
            'fecha_fin' => '2026-03-01',
            'estado' => 'finalizado',
        ]);
        $this->crearHistorial($yaTermino, $otra, ['fecha_inicio' => '2026-03-01']);

        $ids = collect(
            $this->getJson("/api/etapas-productivas/{$etapa->id}/secciones")->assertOk()->json('data')
        )->pluck('id');

        $this->assertTrue($ids->contains($enEtapa->seccion_id));
        $this->assertFalse($ids->contains($yaTermino->seccion_id));
    }

    // ---------- Reportes ----------

    public function test_reporte_areas_por_finca_suma_por_lote_y_total(): void
    {
        $seccion = $this->crearSeccion([
            'area_total_ha' => 20,
            'area_sin_preparar_ha' => 5,
            'area_preparada_ha' => 5,
            'area_sembrada_ha' => 6,
            'area_disponible_ha' => 4,
        ]);

        // Una sección inactiva del mismo lote no debe contarse
        $seccion->lote->secciones()->create([
            'codigo' => 'S-INACTIVA',
            'nombre' => 'Inactiva',
            'area_total_ha' => 50,
            'estado_utilizacion' => 'inactiva',
            'fecha_registro' => '2026-01-20',
            'area_sembrada_ha' => 50,
        ]);

        $respuesta = $this->getJson('/api/reportes/areas-por-finca')->assertOk();

        $this->assertEquals(20, $respuesta->json('data.totales.total'));
        $this->assertEquals(5, $respuesta->json('data.totales.sin_preparar'));
        $this->assertEquals(5, $respuesta->json('data.totales.preparada'));
        $this->assertEquals(6, $respuesta->json('data.totales.sembrada'));
        $this->assertEquals(4, $respuesta->json('data.totales.disponible'));

        $respuesta->assertJsonPath('data.fincas.0.lotes.0.cantidad_secciones', 1);
        $this->assertEquals(6, $respuesta->json('data.fincas.0.lotes.0.areas.sembrada'));
        $this->assertEquals(6, $respuesta->json('data.fincas.0.lotes.0.secciones.0.areas.sembrada'));
    }

    public function test_reporte_produccion_por_etapa_cuenta_secciones_unidades_y_area(): void
    {
        $e1 = $this->crearEtapa();
        $e2 = $this->crearEtapa();
        $sinUsar = $this->crearEtapa();

        // Sección A: dos unidades en la etapa 1 (2 + 3 ha)
        $seccionA = $this->crearSeccion();
        $a1 = $this->crearUnidad($seccionA, 2);
        $a2 = $this->crearUnidad($seccionA, 3);
        $this->crearHistorial($a1, $e1);
        $this->crearHistorial($a2, $e1);

        // Sección B: una unidad en la etapa 2 (4 ha), que antes estuvo en la etapa 1
        $seccionB = $this->crearSeccion();
        $b1 = $this->crearUnidad($seccionB, 4);
        $this->crearHistorial($b1, $e1, ['fecha_fin' => '2026-03-01', 'estado' => 'finalizado']);
        $this->crearHistorial($b1, $e2, ['fecha_inicio' => '2026-03-01']);

        $datos = collect(
            $this->getJson('/api/reportes/produccion-por-etapa')->assertOk()->json('data.etapas')
        );

        $fila1 = $datos->firstWhere('etapa_id', $e1->id);
        $this->assertSame(1, $fila1['cantidad_secciones']);
        $this->assertSame(2, $fila1['cantidad_unidades']);
        $this->assertEquals(5, $fila1['area_sembrada_ha']);

        $fila2 = $datos->firstWhere('etapa_id', $e2->id);
        $this->assertSame(1, $fila2['cantidad_secciones']);
        $this->assertSame(1, $fila2['cantidad_unidades']);
        $this->assertEquals(4, $fila2['area_sembrada_ha']);

        // Una etapa sin unidades aparece en cero
        $fila3 = $datos->firstWhere('etapa_id', $sinUsar->id);
        $this->assertSame(0, $fila3['cantidad_secciones']);
        $this->assertEquals(0, $fila3['area_sembrada_ha']);
    }

    // ---------- Permisos por rol ----------

    public function test_el_rol_consulta_puede_consultar_pero_no_modificar(): void
    {
        Sanctum::actingAs(User::factory()->create(['rol' => 'consulta']));

        $unidad = $this->crearUnidad();
        $etapa = $this->crearEtapa();

        $this->getJson('/api/etapas-productivas')->assertOk();
        $this->getJson('/api/reportes/areas-por-finca')->assertOk();

        $this->postJson('/api/etapas-productivas', ['nombre' => 'X'])->assertForbidden();
        $this->patchJson("/api/etapas-productivas/{$etapa->id}", ['nombre' => 'Y'])->assertForbidden();
        $this->postJson('/api/unidades-productivas', [
            'seccion_id' => $unidad->seccion_id,
            'area_ha' => 1,
            'fecha_siembra' => '2026-01-15',
        ])->assertForbidden();
        $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'etapa_productiva_id' => $etapa->id,
            'fecha_inicio' => '2026-04-01',
        ])->assertForbidden();
    }

    public function test_el_rol_operador_puede_registrar_y_cambiar_etapas(): void
    {
        Sanctum::actingAs(User::factory()->create(['rol' => 'operador']));

        $unidad = $this->crearUnidad();
        $etapa = $this->crearEtapa();

        $this->postJson('/api/etapas-productivas', ['nombre' => 'Hecha por operador'])->assertCreated();
        $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'etapa_productiva_id' => $etapa->id,
            'fecha_inicio' => '2026-04-01',
        ])->assertOk();
    }

    public function test_la_base_de_datos_rechaza_dos_etapas_vigentes_para_una_unidad(): void
    {
        $unidad = $this->crearUnidad();
        $this->crearHistorial($unidad, $this->crearEtapa());
        $segunda = $this->crearEtapa();

        $this->expectException(UniqueConstraintViolationException::class);

        $this->crearHistorial($unidad, $segunda);
    }

    public function test_no_se_puede_reducir_el_area_sembrada_por_debajo_de_las_unidades(): void
    {
        $unidad = $this->crearUnidad(area: 3);

        $this->patchJson("/api/secciones/{$unidad->seccion_id}/areas", ['area_sembrada_ha' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_sembrada_ha');

        $this->assertDatabaseHas('secciones', [
            'id' => $unidad->seccion_id,
            'area_sembrada_ha' => 10,
        ]);

        $this->patchJson("/api/secciones/{$unidad->seccion_id}/areas", ['area_sembrada_ha' => 3])
            ->assertOk()
            ->assertJsonPath('data.area_sembrada_ha', 3);
    }

    public function test_produccion_excluye_jerarquias_inactivas_y_secciones_sin_siembra(): void
    {
        $etapa = $this->crearEtapa();
        $fincaInactiva = $this->crearSeccion();
        $fincaInactiva->lote->finca->update(['estado' => 'inactiva']);
        $loteInactivo = $this->crearSeccion();
        $loteInactivo->lote->update(['estado' => 'inactivo']);
        $seccionInactiva = $this->crearSeccion(['estado_utilizacion' => 'inactiva']);
        $sinSiembra = $this->crearSeccion(['area_sembrada_ha' => 0]);

        foreach ([$fincaInactiva, $loteInactivo, $seccionInactiva, $sinSiembra] as $seccion) {
            $this->crearHistorial($this->crearUnidad($seccion), $etapa);
        }

        $this->getJson("/api/etapas-productivas/{$etapa->id}/secciones")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/reportes/produccion-por-etapa')
            ->assertOk()
            ->assertJsonPath('data.etapas.0.cantidad_secciones', 0)
            ->assertJsonPath('data.totales.cantidad_unidades', 0)
            ->assertJsonPath('data.totales.area_sembrada_ha', 0);
    }

    public function test_reportes_coinciden_con_los_datos_de_ejemplo(): void
    {
        $this->seed();

        $this->getJson('/api/reportes/areas-por-finca')
            ->assertOk()
            ->assertJsonPath('data.totales.sembrada', 57)
            ->assertJsonPath('data.totales.preparada', 25)
            ->assertJsonPath('data.totales.sin_preparar', 63)
            ->assertJsonPath('data.totales.disponible', 20);

        $this->getJson('/api/reportes/produccion-por-etapa')
            ->assertOk()
            ->assertJsonPath('data.totales.cantidad_unidades', 4)
            ->assertJsonPath('data.totales.area_sembrada_ha', 57)
            ->assertJsonFragment(['etapa' => 'Desarrollo vegetativo', 'cantidad_secciones' => 1, 'cantidad_unidades' => 2, 'area_sembrada_ha' => 20])
            ->assertJsonFragment(['etapa' => 'Inducción floral', 'cantidad_secciones' => 1, 'cantidad_unidades' => 1, 'area_sembrada_ha' => 7])
            ->assertJsonFragment(['etapa' => 'Floración', 'cantidad_secciones' => 1, 'cantidad_unidades' => 1, 'area_sembrada_ha' => 30]);
    }
}
