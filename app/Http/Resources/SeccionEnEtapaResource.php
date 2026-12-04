<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeccionEnEtapaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lote_id' => $this->lote_id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'area_total_ha' => (float) $this->area_total_ha,
            'area_sembrada_ha' => (float) $this->area_sembrada_ha,
            'estado_utilizacion' => $this->estado_utilizacion,
        ];
    }
}
