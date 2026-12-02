<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnidadProductiva extends Model
{
    protected $table = 'unidades_productivas';

    public $timestamps = false;

    protected $fillable = [
        'seccion_id',
        'area_ha',
        'fecha_siembra',
    ];

    protected function casts(): array
    {
        return [
            'area_ha' => 'decimal:2',
            'fecha_siembra' => 'date:Y-m-d',
        ];
    }

    public function seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class);
    }

    public function historialEtapas(): HasMany
    {
        return $this->hasMany(HistorialEtapa::class);
    }
}
