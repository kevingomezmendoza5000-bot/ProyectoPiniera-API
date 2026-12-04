<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Finca;
use App\Models\Seccion;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReporteController extends Controller
{
    // GET /api/reportes/areas-por-finca
    public function areasPorFinca(): JsonResponse
    {
        $fincas = Finca::query()
            ->where('estado', 'activa')
            ->with([
                'lotes' => fn ($q) => $q->where('estado', 'activo')->orderBy('id'),
                'lotes.secciones' => fn ($q) => $q->where('estado_utilizacion', '!=', 'inactiva')->orderBy('id'),
            ])
            ->orderBy('id')
            ->get();

        $todas = $fincas->flatMap(fn ($f) => $f->lotes)->flatMap(fn ($l) => $l->secciones);

        return response()->json([
            'data' => [
                'totales' => $this->areas($todas),
                'fincas' => $fincas->map(function ($finca) {
                    $seccionesFinca = $finca->lotes->flatMap(fn ($l) => $l->secciones);

                    return [
                        'id' => $finca->id,
                        'codigo' => $finca->codigo,
                        'nombre' => $finca->nombre,
                        'area_total_ha' => (float) $finca->area_total_ha,
                        'areas' => $this->areas($seccionesFinca),
                        'lotes' => $finca->lotes->map(fn ($lote) => [
                            'id' => $lote->id,
                            'codigo' => $lote->codigo,
                            'nombre' => $lote->nombre,
                            'cantidad_secciones' => $lote->secciones->count(),
                            'areas' => $this->areas($lote->secciones),
                            'secciones' => $lote->secciones->map(fn ($s) => [
                                'id' => $s->id,
                                'codigo' => $s->codigo,
                                'nombre' => $s->nombre,
                                'estado_utilizacion' => $s->estado_utilizacion,
                                'areas' => $this->areas(collect([$s])),
                            ])->values(),
                        ])->values(),
                    ];
                })->values(),
            ],
        ]);
    }

    // GET /api/reportes/produccion-por-etapa
    // Cantidad de secciones, unidades y área sembrada por etapa (solo etapas vigentes)
    public function produccionPorEtapa(): JsonResponse
    {
        $filas = DB::table('etapas_productivas as e')
            ->leftJoin('historial_etapas as h', function ($join) {
                $join->on('h.etapa_productiva_id', '=', 'e.id')
                    ->whereNull('h.fecha_fin')
                    ->whereIn('h.seccion_id', Seccion::query()->enProduccion()->select('id'));
            })
            ->leftJoin('unidades_productivas as u', 'u.id', '=', 'h.unidad_productiva_id')
            ->groupBy('e.id', 'e.nombre')
            ->orderBy('e.id')
            ->selectRaw('e.id as etapa_id, e.nombre as etapa,
                COUNT(DISTINCT h.seccion_id) as cantidad_secciones,
                COUNT(h.id) as cantidad_unidades,
                COALESCE(SUM(u.area_ha), 0) as area_sembrada_ha')
            ->get()
            ->map(fn ($f) => [
                'etapa_id' => (int) $f->etapa_id,
                'etapa' => $f->etapa,
                'cantidad_secciones' => (int) $f->cantidad_secciones,
                'cantidad_unidades' => (int) $f->cantidad_unidades,
                'area_sembrada_ha' => round((float) $f->area_sembrada_ha, 2),
            ]);

        return response()->json([
            'data' => [
                'etapas' => $filas,
                'totales' => [
                    'cantidad_unidades' => $filas->sum('cantidad_unidades'),
                    'area_sembrada_ha' => round($filas->sum('area_sembrada_ha'), 2),
                ],
            ],
        ]);
    }

    // Suma de las cuatro áreas (más el total) de una colección de secciones
    private function areas(Collection $secciones): array
    {
        $suma = fn (string $columna) => round(
            (float) $secciones->sum(fn ($s) => (float) $s->$columna),
            2
        );

        return [
            'total' => $suma('area_total_ha'),
            'sin_preparar' => $suma('area_sin_preparar_ha'),
            'preparada' => $suma('area_preparada_ha'),
            'sembrada' => $suma('area_sembrada_ha'),
            'disponible' => $suma('area_disponible_ha'),
        ];
    }
}
