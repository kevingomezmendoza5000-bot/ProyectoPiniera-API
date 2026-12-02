<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FincaResource;
use App\Http\Resources\LoteResource;
use App\Models\Finca;
use App\Models\Seccion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FincaController extends Controller
{
    // GET /api/fincas  (por defecto solo las activas; ?estado=inactiva o ?estado=todas)
    public function index(Request $request)
    {
        $request->validate([
            'estado' => ['nullable', Rule::in(['activa', 'inactiva', 'todas'])],
        ]);

        $estado = $request->query('estado', 'activa');

        $fincas = Finca::query()
            ->when($estado !== 'todas', fn ($q) => $q->where('estado', $estado))
            ->orderBy('id')
            ->get();

        return FincaResource::collection($fincas);
    }

    // POST /api/fincas
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'codigo' => ['required', 'string', 'max:50', 'unique:fincas,codigo'],
            'ubicacion' => ['required', 'string', 'max:255'],
            'area_total_ha' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'estado' => ['nullable', Rule::in(['activa', 'inactiva'])],
            'fecha_registro' => ['nullable', 'date'],
        ]);

        $datos['estado'] ??= 'activa';
        $datos['fecha_registro'] ??= now()->toDateString();

        $finca = Finca::create($datos);

        return FincaResource::make($finca)->response()->setStatusCode(201);
    }

    // GET /api/fincas/{finca}  (se puede consultar aunque esté inactiva)
    public function show(Finca $finca): FincaResource
    {
        return FincaResource::make($finca);
    }

    // PUT o PATCH /api/fincas/{finca}
    public function update(Request $request, Finca $finca): FincaResource
    {
        $datos = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'codigo' => [
                'sometimes', 'required', 'string', 'max:50',
                Rule::unique('fincas', 'codigo')->ignore($finca->id),
            ],
            'ubicacion' => ['sometimes', 'required', 'string', 'max:255'],
            'area_total_ha' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:99999999.99'],
            'estado' => ['sometimes', 'required', Rule::in(['activa', 'inactiva'])],
            'fecha_registro' => ['sometimes', 'required', 'date'],
        ]);

        $finca->update($datos);

        return FincaResource::make($finca);
    }

    // DELETE /api/fincas/{finca}  (eliminación lógica: no borra, la deja inactiva)
    public function destroy(Finca $finca): JsonResponse
    {
        $finca->update(['estado' => 'inactiva']);

        return response()->json([
            'message' => 'Finca desactivada correctamente (eliminación lógica)',
        ]);
    }

    // GET /api/fincas/{finca}/lotes  (por defecto solo lotes activos; ?estado=inactivo o ?estado=todos)
    public function lotes(Request $request, Finca $finca)
    {
        $request->validate([
            'estado' => ['nullable', Rule::in(['activo', 'inactivo', 'todos'])],
        ]);

        $estado = $request->query('estado', 'activo');

        $lotes = $finca->lotes()
            ->when($estado !== 'todos', fn ($q) => $q->where('estado', $estado))
            ->orderBy('id')
            ->get();

        return LoteResource::collection($lotes);
    }

    // GET /api/fincas/{finca}/resumen  (versión inicial del resumen productivo)
    public function resumen(Finca $finca): JsonResponse
    {
        $loteIds = $finca->lotes()->where('estado', 'activo')->pluck('id');

        $secciones = Seccion::query()
            ->whereIn('lote_id', $loteIds)
            ->where('estado_utilizacion', '!=', 'inactiva');

        $suma = fn (string $columna) => round((float) (clone $secciones)->sum($columna), 2);

        return response()->json([
            'data' => [
                'finca' => FincaResource::make($finca)->resolve(),
                'cantidad_lotes' => $loteIds->count(),
                'cantidad_secciones' => (clone $secciones)->count(),
                'secciones_en_produccion' => (clone $secciones)->where('area_sembrada_ha', '>', 0)->count(),
                'areas_ha' => [
                    'total_secciones' => $suma('area_total_ha'),
                    'sin_preparar' => $suma('area_sin_preparar_ha'),
                    'preparada' => $suma('area_preparada_ha'),
                    'sembrada' => $suma('area_sembrada_ha'),
                    'disponible' => $suma('area_disponible_ha'),
                ],
            ],
        ]);
    }
}
