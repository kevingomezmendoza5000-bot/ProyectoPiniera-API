<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Seccion extends Model
{
    protected $table = 'secciones';

    public $timestamps = false;

    protected $fillable = [
        'lote_id',
        'codigo',
        'nombre',
        'area_total_ha',
        'estado_utilizacion',
        'fecha_registro',
        'area_sin_preparar_ha',
        'area_preparada_ha',
        'area_sembrada_ha',
        'area_disponible_ha',
    ];

    protected function casts(): array
    {
        return [
            'area_total_ha' => 'decimal:2',
            'fecha_registro' => 'date:Y-m-d',
            'area_sin_preparar_ha' => 'decimal:2',
            'area_preparada_ha' => 'decimal:2',
            'area_sembrada_ha' => 'decimal:2',
            'area_disponible_ha' => 'decimal:2',
        ];
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    public function unidadesProductivas(): HasMany
    {
        return $this->hasMany(UnidadProductiva::class);
    }

    public function historialEtapas(): HasMany
    {
        return $this->hasMany(HistorialEtapa::class);
    }
}
