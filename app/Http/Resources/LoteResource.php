<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'finca_id' => $this->finca_id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'area_total_ha' => (float) $this->area_total_ha,
            'estado' => $this->estado,
        ];
    }
}
