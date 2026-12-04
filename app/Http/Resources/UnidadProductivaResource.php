<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnidadProductivaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'seccion_id' => $this->seccion_id,
            'area_ha' => (float) $this->area_ha,
            'fecha_siembra' => $this->fecha_siembra?->format('Y-m-d'),
        ];
    }
}
