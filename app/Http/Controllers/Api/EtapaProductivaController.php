<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EtapaProductivaResource;
use App\Http\Resources\SeccionEnEtapaResource;
use App\Models\EtapaProductiva;
use App\Models\Seccion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class EtapaProductivaController extends Controller
{
    // GET /api/etapas-productivas
    public function index(): AnonymousResourceCollection
    {
        return EtapaProductivaResource::collection(
            EtapaProductiva::query()->orderBy('id')->get()
        );
    }

    // POST /api/etapas-productivas
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'unique:etapas_productivas,nombre'],
        ]);

        $etapa = EtapaProductiva::create($datos);

        return EtapaProductivaResource::make($etapa)->response()->setStatusCode(201);
    }

    // PUT o PATCH /api/etapas-productivas/{etapa}
    public function update(Request $request, EtapaProductiva $etapa): EtapaProductivaResource
    {
        $datos = $request->validate([
            'nombre' => [
                'sometimes', 'required', 'string', 'max:255',
                Rule::unique('etapas_productivas', 'nombre')->ignore($etapa->id),
            ],
        ]);

        $etapa->update($datos);

        return EtapaProductivaResource::make($etapa);
    }

    // GET /api/etapas-productivas/{etapa}/secciones
    // Secciones que tienen al menos una unidad con esta etapa como vigente
    public function secciones(EtapaProductiva $etapa): AnonymousResourceCollection
    {
        $secciones = Seccion::query()
            ->enProduccion()
            ->whereHas('historialEtapas', function ($q) use ($etapa) {
                $q->where('etapa_productiva_id', $etapa->id)->whereNull('fecha_fin');
            })
            ->orderBy('id')
            ->get();

        return SeccionEnEtapaResource::collection($secciones);
    }
}
