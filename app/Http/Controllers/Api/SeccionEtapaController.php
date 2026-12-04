<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HistorialEtapaResource;
use App\Models\Seccion;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SeccionEtapaController extends Controller
{
    // GET /api/secciones/{seccion}/etapa-actual
    // Una etapa vigente por cada unidad productiva de la sección
    public function etapaActual(Seccion $seccion): AnonymousResourceCollection
    {
        $vigentes = $seccion->historialEtapas()
            ->whereNull('fecha_fin')
            ->with('etapaProductiva')
            ->orderBy('unidad_productiva_id')
            ->get();

        return HistorialEtapaResource::collection($vigentes);
    }

    // GET /api/secciones/{seccion}/historial
    public function historial(Seccion $seccion): AnonymousResourceCollection
    {
        $registros = $seccion->historialEtapas()
            ->with('etapaProductiva')
            ->orderBy('fecha_inicio')
            ->orderBy('id')
            ->get();

        return HistorialEtapaResource::collection($registros);
    }
}
