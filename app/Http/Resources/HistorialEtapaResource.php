<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HistorialEtapaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'seccion_id' => $this->seccion_id,
            'unidad_productiva_id' => $this->unidad_productiva_id,
            'etapa_productiva_id' => $this->etapa_productiva_id,
            'etapa' => $this->whenLoaded('etapaProductiva', fn () => $this->etapaProductiva->nombre),
            'fecha_inicio' => $this->fecha_inicio?->format('Y-m-d'),
            'fecha_fin' => $this->fecha_fin?->format('Y-m-d'),
            'observaciones' => $this->observaciones,
            'estado' => $this->estado,
        ];
    }
}
