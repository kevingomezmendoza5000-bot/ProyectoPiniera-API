<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SeccionResource;
use App\Models\Lote;
use App\Models\Seccion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SeccionController extends Controller
{
    // GET /api/secciones?condicion=en_produccion|preparada|sin_preparar|disponible|sin_utilizar
    // Por defecto no muestra las inactivas; ?estado=inactiva o ?estado=todas
    public function index(Request $request)
    {
        $request->validate([
            'condicion' => ['nullable', Rule::in([
                'en_produccion', 'preparada', 'sin_preparar', 'disponible', 'sin_utilizar',
            ])],
            'estado' => ['nullable', Rule::in(['activa', 'inactiva', 'todas'])],
            'lote_id' => ['nullable', 'integer'],
        ]);

        $estado = $request->query('estado', 'activa');

        $secciones = Seccion::query()
            ->when($estado === 'activa', fn ($q) => $q->where('estado_utilizacion', '!=', 'inactiva'))
            ->when($estado === 'inactiva', fn ($q) => $q->where('estado_utilizacion', 'inactiva'))
            ->when($request->filled('lote_id'), fn ($q) => $q->where('lote_id', $request->query('lote_id')))
            ->when($request->query('condicion'), function ($q, $condicion) {
                match ($condicion) {
                    'en_produccion' => $q->where('area_sembrada_ha', '>', 0),
                    'preparada' => $q->where('area_preparada_ha', '>', 0),
                    'sin_preparar' => $q->where('area_sin_preparar_ha', '>', 0),
                    'disponible' => $q->where('area_disponible_ha', '>', 0),
                    'sin_utilizar' => $q->where('estado_utilizacion', 'sin_utilizar'),
                };
            })
            ->orderBy('id')
            ->get();

        return SeccionResource::collection($secciones);
    }

    // POST /api/secciones
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'lote_id' => ['required', 'integer', 'exists:lotes,id'],
            'nombre' => ['required', 'string', 'max:255'],
            'codigo' => [
                'required', 'string', 'max:50',
                Rule::unique('secciones', 'codigo')->where('lote_id', $request->input('lote_id')),
            ],
            'area_total_ha' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'fecha_registro' => ['nullable', 'date'],
        ]);

        $lote = Lote::findOrFail($datos['lote_id']);

        if ($lote->estado !== 'activo') {
            throw ValidationException::withMessages([
                'lote_id' => ['El lote está inactivo, no se pueden registrar secciones en él'],
            ]);
        }

        $datos['fecha_registro'] ??= now()->toDateString();
        $datos['estado_utilizacion'] = 'sin_utilizar';
        $datos['area_sin_preparar_ha'] = 0;
        $datos['area_preparada_ha'] = 0;
        $datos['area_sembrada_ha'] = 0;
        $datos['area_disponible_ha'] = 0;

        $seccion = Seccion::create($datos);

        return SeccionResource::make($seccion)->response()->setStatusCode(201);
    }

    // GET /api/secciones/{seccion} (se puede consultar aunque esté inactiva)
    public function show(Seccion $seccion): SeccionResource
    {
        return SeccionResource::make($seccion);
    }

    // PUT o PATCH /api/secciones/{seccion}
    public function update(Request $request, Seccion $seccion): SeccionResource
    {
        $datos = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'codigo' => [
                'sometimes', 'required', 'string', 'max:50',
                Rule::unique('secciones', 'codigo')
                    ->where('lote_id', $seccion->lote_id)
                    ->ignore($seccion->id),
            ],
            'area_total_ha' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:99999999.99'],
            'fecha_registro' => ['sometimes', 'required', 'date'],
        ]);

        // El área total nueva no puede quedar por debajo de las áreas ya clasificadas
        if (isset($datos['area_total_ha'])) {
            $clasificada = round(
                (float) $seccion->area_sin_preparar_ha
                + (float) $seccion->area_preparada_ha
                + (float) $seccion->area_sembrada_ha
                + (float) $seccion->area_disponible_ha,
                2
            );

            if (round((float) $datos['area_total_ha'], 2) < $clasificada) {
                throw ValidationException::withMessages([
                    'area_total_ha' => ["El área total no puede ser menor que la suma de las áreas clasificadas ($clasificada ha)"],
                ]);
            }
        }

        $seccion->update($datos);

        return SeccionResource::make($seccion);
    }

    // RF-04: GET /api/secciones/{seccion}/areas
    public function areas(Seccion $seccion): JsonResponse
    {
        return response()->json([
            'data' => [
                'seccion_id' => $seccion->id,
                'area_total_ha' => (float) $seccion->area_total_ha,
                'area_sin_preparar_ha' => (float) $seccion->area_sin_preparar_ha,
                'area_preparada_ha' => (float) $seccion->area_preparada_ha,
                'area_sembrada_ha' => (float) $seccion->area_sembrada_ha,
                'area_disponible_ha' => (float) $seccion->area_disponible_ha,
                'estado_utilizacion' => $seccion->estado_utilizacion,
            ],
        ]);
    }

    // RF-04: PATCH /api/secciones/{seccion}/areas
    public function actualizarAreas(Request $request, Seccion $seccion): JsonResponse
    {
        $datos = $request->validate([
            'area_sin_preparar_ha' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999.99'],
            'area_preparada_ha' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999.99'],
            'area_sembrada_ha' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999.99'],
            'area_disponible_ha' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999.99'],
        ]);

        return DB::transaction(function () use ($datos, $seccion) {
            $seccion = Seccion::query()->lockForUpdate()->findOrFail($seccion->id);

            // No modificar las áreas de una sección inactiva
            if ($seccion->estado_utilizacion === 'inactiva') {
                throw ValidationException::withMessages([
                    'seccion' => ['No se pueden actualizar las áreas de una sección inactiva'],
                ]);
            }

            $campos = [
                'area_sin_preparar_ha',
                'area_preparada_ha',
                'area_sembrada_ha',
                'area_disponible_ha',
            ];

            $areas = [];

            // Combinar los valores enviados con los valores actuales
            foreach ($campos as $campo) {
                $areas[$campo] = round(
                    (float) ($datos[$campo] ?? $seccion->$campo),
                    2
                );
            }

            // Validar que la suma no supere el área total
            $suma = round(array_sum($areas), 2);

            if ($suma > round((float) $seccion->area_total_ha, 2)) {
                throw ValidationException::withMessages([
                    'areas' => [
                        'La suma de las áreas clasificadas no puede superar el área total de la sección',
                    ],
                ]);
            }

            $areaAsignada = round((float) $seccion->unidadesProductivas()->sum('area_ha'), 2);

            if ($areas['area_sembrada_ha'] < $areaAsignada) {
                throw ValidationException::withMessages([
                    'area_sembrada_ha' => ['El área sembrada no puede ser menor al área asignada a las unidades productivas'],
                ]);
            }

            // Actualizar automáticamente el estado de utilización
            $areas['estado_utilizacion'] = match (true) {
                $areas['area_sembrada_ha'] > 0 => 'en_produccion',
                $areas['area_preparada_ha'] > 0 => 'en_preparacion',
                default => 'sin_utilizar',
            };

            $seccion->update($areas);

            return $this->areas($seccion->refresh());
        }, 3);
    }

    // DELETE /api/secciones/{seccion} (eliminación lógica)
    public function destroy(Seccion $seccion): JsonResponse
    {
        $seccion->update(['estado_utilizacion' => 'inactiva']);

        return response()->json([
            'message' => 'Sección desactivada correctamente (eliminación lógica)',
        ]);
    }
}
