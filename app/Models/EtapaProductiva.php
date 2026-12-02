<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EtapaProductiva extends Model
{
    protected $table = 'etapas_productivas';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
    ];

    public function historialEtapas(): HasMany
    {
        return $this->hasMany(HistorialEtapa::class);
    }
}
