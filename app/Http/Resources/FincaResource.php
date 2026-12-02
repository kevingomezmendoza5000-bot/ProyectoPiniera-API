<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FincaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'ubicacion' => $this->ubicacion,
            'area_total_ha' => (float) $this->area_total_ha,
            'estado' => $this->estado,
            'fecha_registro' => $this->fecha_registro?->format('Y-m-d'),
        ];
    }
}
