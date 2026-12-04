<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HistorialEtapaResource;
use App\Http\Resources\UnidadProductivaResource;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UnidadProductivaController extends Controller
{
    // POST /api/unidades-productivas
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'seccion_id' => ['required', 'integer', 'exists:secciones,id'],
            'area_ha' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'fecha_siembra' => ['required', 'date'],
        ]);

        $unidad = DB::transaction(function () use ($datos) {
            $seccion = Seccion::query()->lockForUpdate()->findOrFail($datos['seccion_id']);

            if (! Seccion::query()->enProduccion()->whereKey($seccion->id)->exists()) {
                throw ValidationException::withMessages([
                    'seccion_id' => ['La unidad debe pertenecer a una sección activa con área sembrada'],
                ]);
            }

            $sembrada = (float) $seccion->area_sembrada_ha;
            $datos['area_ha'] = round((float) $datos['area_ha'], 2);
            $usada = round((float) $seccion->unidadesProductivas()->sum('area_ha'), 2);

            if (round($usada + $datos['area_ha'], 2) > $sembrada) {
                $libre = round($sembrada - $usada, 2);

                throw ValidationException::withMessages([
                    'area_ha' => ["La suma de las unidades supera el área sembrada de la sección (disponible: {$libre} ha)"],
                ]);
            }

            return $seccion->unidadesProductivas()->create($datos);
        }, 3);

        return UnidadProductivaResource::make($unidad)->response()->setStatusCode(201);
    }

    // PATCH /api/unidades-productivas/{unidad}/etapa
    public function cambiarEtapa(Request $request, UnidadProductiva $unidad): JsonResponse
    {
        $datos = $request->validate([
            'etapa_productiva_id' => ['required', 'integer', 'exists:etapas_productivas,id'],
            'fecha_inicio' => ['required', 'date'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        $inicio = Carbon::parse($datos['fecha_inicio'])->startOfDay();

        $nuevo = DB::transaction(function () use ($unidad, $datos, $inicio) {
            $seccion = Seccion::query()->lockForUpdate()->findOrFail($unidad->seccion_id);

            if (! Seccion::query()->enProduccion()->whereKey($seccion->id)->exists()) {
                throw ValidationException::withMessages([
                    'seccion_id' => ['La unidad debe pertenecer a una sección activa con área sembrada'],
                ]);
            }

            $vigente = $unidad->historialEtapas()->whereNull('fecha_fin')->first();

            if ($vigente !== null) {
                if ($inicio->lt($vigente->fecha_inicio)) {
                    throw ValidationException::withMessages([
                        'fecha_inicio' => ['La fecha de inicio no puede ser anterior a la de la etapa vigente'],
                    ]);
                }

                if ((int) $vigente->etapa_productiva_id === (int) $datos['etapa_productiva_id']) {
                    throw ValidationException::withMessages([
                        'etapa_productiva_id' => ['La unidad ya está en esa etapa'],
                    ]);
                }

                $vigente->update([
                    'fecha_fin' => $inicio->toDateString(),
                    'estado' => 'finalizado',
                ]);
            }

            return $unidad->historialEtapas()->create([
                'seccion_id' => $seccion->id,
                'etapa_productiva_id' => $datos['etapa_productiva_id'],
                'fecha_inicio' => $inicio->toDateString(),
                'fecha_fin' => null,
                'observaciones' => $datos['observaciones'] ?? null,
                'estado' => 'activo',
            ]);
        }, 3);

        return HistorialEtapaResource::make($nuevo->load('etapaProductiva'))->response()->setStatusCode(200);
    }

    // GET /api/unidades-productivas/{unidad}/historial
    public function historial(UnidadProductiva $unidad): AnonymousResourceCollection
    {
        $registros = $unidad->historialEtapas()
            ->with('etapaProductiva')
            ->orderBy('fecha_inicio')
            ->orderBy('id')
            ->get();

        return HistorialEtapaResource::collection($registros);
    }

    // GET /api/unidades-productivas/{unidad}/etapa-actual
    public function etapaActual(UnidadProductiva $unidad): JsonResponse
    {
        $actual = $unidad->historialEtapas()
            ->whereNull('fecha_fin')
            ->with('etapaProductiva')
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->first();

        return response()->json([
            'data' => $actual ? HistorialEtapaResource::make($actual)->resolve() : null,
        ]);
    }
}
