<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LoteSeccionSeguridadTest extends TestCase
{
    use RefreshDatabase;

    private function crearLote(string $codigo = 'L-SEG'): Lote
    {
        $finca = Finca::firstOrCreate(['codigo' => 'FIN-SEG'], [
            'nombre' => 'Finca Seg',
            'ubicacion' => 'Pital, San Carlos',
            'area_total_ha' => 100,
            'estado' => 'activa',
            'fecha_registro' => '2026-01-15',
        ]);

        return $finca->lotes()->create([
            'codigo' => $codigo,
            'nombre' => "Lote $codigo",
            'area_total_ha' => 50,
            'estado' => 'activo',
        ]);
    }

    private function crearSeccion(Lote $lote, string $codigo = 'S-SEG', array $datos = []): Seccion
    {
        return $lote->secciones()->create(array_merge([
            'codigo' => $codigo,
            'nombre' => "Seccion $codigo",
            'area_total_ha' => 10,
            'estado_utilizacion' => 'sin_utilizar',
            'fecha_registro' => '2026-01-20',
            'area_sin_preparar_ha' => 0,
            'area_preparada_ha' => 0,
            'area_sembrada_ha' => 0,
            'area_disponible_ha' => 0,
        ], $datos));
    }

    public function test_lotes_y_secciones_sin_token_devuelven_401(): void
    {
        $lote = $this->crearLote();
        $seccion = $this->crearSeccion($lote);

        $rutas = [
            ['GET', '/api/lotes'],
            ['GET', "/api/lotes/{$lote->id}"],
            ['GET', "/api/lotes/{$lote->id}/secciones"],
            ['POST', "/api/fincas/{$lote->finca_id}/lotes"],
            ['PATCH', "/api/lotes/{$lote->id}"],
            ['DELETE', "/api/lotes/{$lote->id}"],
            ['GET', '/api/secciones'],
            ['GET', "/api/secciones/{$seccion->id}"],
            ['POST', '/api/secciones'],
            ['PATCH', "/api/secciones/{$seccion->id}"],
            ['DELETE', "/api/secciones/{$seccion->id}"],
        ];

        foreach ($rutas as [$metodo, $ruta]) {
            $this->json($metodo, $ruta)->assertUnauthorized();
        }
    }

    public function test_consulta_no_puede_actualizar_ni_eliminar(): void
    {
        $lote = $this->crearLote();
        $seccion = $this->crearSeccion($lote);
        Sanctum::actingAs(User::factory()->create(['rol' => 'consulta']));

        $this->putJson("/api/lotes/{$lote->id}", ['nombre' => 'X'])->assertForbidden();
        $this->patchJson("/api/lotes/{$lote->id}", ['nombre' => 'X'])->assertForbidden();
        $this->deleteJson("/api/lotes/{$lote->id}")->assertForbidden();
        $this->patchJson("/api/secciones/{$seccion->id}", ['nombre' => 'X'])->assertForbidden();
        $this->deleteJson("/api/secciones/{$seccion->id}")->assertForbidden();
    }

    public function test_solo_el_admin_puede_cambiar_el_estado_de_un_lote(): void
    {
        $lote = $this->crearLote();

        Sanctum::actingAs(User::factory()->create(['rol' => 'operador']));
        $this->patchJson("/api/lotes/{$lote->id}", ['estado' => 'inactivo'])->assertForbidden();
        $this->assertDatabaseHas('lotes', ['id' => $lote->id, 'estado' => 'activo']);
        $this->patchJson("/api/lotes/{$lote->id}", ['nombre' => 'Renombrado'])->assertOk();

        Sanctum::actingAs(User::factory()->create(['rol' => 'admin']));
        $this->patchJson("/api/lotes/{$lote->id}", ['estado' => 'inactivo'])->assertOk();
        $this->assertDatabaseHas('lotes', ['id' => $lote->id, 'estado' => 'inactivo']);
    }

    public function test_patch_de_seccion_ignora_lote_areas_y_estado(): void
    {
        $lote = $this->crearLote('L-A');
        $otroLote = $this->crearLote('L-B');
        $seccion = $this->crearSeccion($lote);
        Sanctum::actingAs(User::factory()->create(['rol' => 'admin']));

        $this->patchJson("/api/secciones/{$seccion->id}", [
            'nombre' => 'Nuevo nombre',
            'lote_id' => $otroLote->id,
            'area_sembrada_ha' => 5,
            'area_sin_preparar_ha' => 3,
            'estado_utilizacion' => 'en_produccion',
        ])->assertOk()->assertJsonPath('data.nombre', 'Nuevo nombre');

        $seccion->refresh();
        $this->assertEquals($lote->id, $seccion->lote_id);
        $this->assertEquals('sin_utilizar', $seccion->estado_utilizacion);
        $this->assertEquals(0, (float) $seccion->area_sembrada_ha);
        $this->assertEquals(0, (float) $seccion->area_sin_preparar_ha);
    }

    public function test_filtro_condicion_disponible(): void
    {
        $lote = $this->crearLote();
        Sanctum::actingAs(User::factory()->create(['rol' => 'consulta']));
        $conArea = $this->crearSeccion($lote, 'S-1', ['area_disponible_ha' => 3]);
        $this->crearSeccion($lote, 'S-2');

        $this->getJson('/api/secciones?condicion=disponible')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $conArea->id);
    }
}
