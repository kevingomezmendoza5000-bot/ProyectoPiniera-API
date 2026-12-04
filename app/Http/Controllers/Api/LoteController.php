<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LoteResource;
use App\Http\Resources\SeccionResource;
use App\Models\Finca;
use App\Models\Lote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LoteController extends Controller
{
    // GET /api/lotes (por defecto solo activos; ?estado=inactivo o ?estado=todos)
    public function index(Request $request)
    {
        $request->validate([
            'estado' => ['nullable', Rule::in(['activo', 'inactivo', 'todos'])],
        ]);

        $estado = $request->query('estado', 'activo');

        $lotes = Lote::query()
            ->when($estado !== 'todos', fn ($q) => $q->where('estado', $estado))
            ->orderBy('id')
            ->get();

        return LoteResource::collection($lotes);
    }

    // POST /api/fincas/{finca}/lotes
    public function store(Request $request, Finca $finca): JsonResponse
    {
        if ($finca->estado !== 'activa') {
            throw ValidationException::withMessages([
                'finca_id' => ['La finca está inactiva, no se pueden registrar lotes en ella'],
            ]);
        }

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'codigo' => [
                'required', 'string', 'max:50',
                Rule::unique('lotes', 'codigo')->where('finca_id', $finca->id),
            ],
            'area_total_ha' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'estado' => ['nullable', Rule::in(['activo', 'inactivo'])],
        ]);

        $datos['estado'] ??= 'activo';

        $lote = $finca->lotes()->create($datos);

        return LoteResource::make($lote)->response()->setStatusCode(201);
    }

    // GET /api/lotes/{lote} (se puede consultar aunque esté inactivo)
    public function show(Lote $lote): LoteResource
    {
        return LoteResource::make($lote);
    }

    // PUT o PATCH /api/lotes/{lote}
    public function update(Request $request, Lote $lote): LoteResource
    {
        $datos = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'codigo' => [
                'sometimes', 'required', 'string', 'max:50',
                Rule::unique('lotes', 'codigo')
                    ->where('finca_id', $lote->finca_id)
                    ->ignore($lote->id),
            ],
            'area_total_ha' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:99999999.99'],
            'estado' => ['sometimes', 'required', Rule::in(['activo', 'inactivo'])],
        ]);

        if (array_key_exists('estado', $datos) && $request->user()->rol !== 'admin') {
            abort(403, 'Solo un administrador puede cambiar el estado de un lote');
        }

        $lote->update($datos);

        return LoteResource::make($lote);
    }

    // DELETE /api/lotes/{lote} (eliminación lógica, no toca las secciones)
    public function destroy(Lote $lote): JsonResponse
    {
        $lote->update(['estado' => 'inactivo']);

        return response()->json([
            'message' => 'Lote desactivado correctamente (eliminación lógica)',
        ]);
    }

    // GET /api/lotes/{lote}/secciones
    public function secciones(Request $request, Lote $lote)
    {
        $request->validate([
            'estado' => ['nullable', Rule::in(['activa', 'inactiva', 'todas'])],
        ]);

        $estado = $request->query('estado', 'activa');

        $secciones = $lote->secciones()
            ->when($estado === 'activa', fn ($q) => $q->where('estado_utilizacion', '!=', 'inactiva'))
            ->when($estado === 'inactiva', fn ($q) => $q->where('estado_utilizacion', 'inactiva'))
            ->orderBy('id')
            ->get();

        return SeccionResource::collection($secciones);
    }

    // RF-04: GET /api/lotes/{lote}/resumen
    public function resumen(Lote $lote): JsonResponse
    {
        $secciones = $lote->secciones()
            ->where('estado_utilizacion', '!=', 'inactiva');

        $suma = fn (string $columna) => round(
            (float) (clone $secciones)->sum($columna),
            2
        );

        return response()->json([
            'data' => [
                'lote' => LoteResource::make($lote)->resolve(),
                'cantidad_secciones' => (clone $secciones)->count(),
                'secciones_en_produccion' => (clone $secciones)
                    ->where('area_sembrada_ha', '>', 0)
                    ->count(),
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
