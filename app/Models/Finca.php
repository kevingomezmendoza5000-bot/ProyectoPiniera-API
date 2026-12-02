<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Finca extends Model
{
    protected $table = 'fincas';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'codigo',
        'ubicacion',
        'area_total_ha',
        'estado',
        'fecha_registro',
    ];

    protected function casts(): array
    {
        return [
            'area_total_ha' => 'decimal:2',
            'fecha_registro' => 'date:Y-m-d',
        ];
    }

    public function lotes(): HasMany
    {
        return $this->hasMany(Lote::class);
    }
}
