<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeccionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lote_id' => $this->lote_id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'area_total_ha' => (float) $this->area_total_ha,
            'estado_utilizacion' => $this->estado_utilizacion,
            'fecha_registro' => $this->fecha_registro?->format('Y-m-d'),
            'areas_ha' => [
                'sin_preparar' => (float) $this->area_sin_preparar_ha,
                'preparada' => (float) $this->area_preparada_ha,
                'sembrada' => (float) $this->area_sembrada_ha,
                'disponible' => (float) $this->area_disponible_ha,
            ],
        ];
    }
}
