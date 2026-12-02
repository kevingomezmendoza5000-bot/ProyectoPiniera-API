<?php

namespace Database\Seeders;

use App\Models\EtapaProductiva;
use Illuminate\Database\Seeder;

class EtapaProductivaSeeder extends Seeder
{
    public function run(): void
    {
        $etapas = [
            'Preparación del terreno',
            'Siembra',
            'Desarrollo vegetativo',
            'Inducción floral',
            'Floración',
            'Desarrollo del fruto',
            'Maduración',
            'Cosecha',
            'Renovación o preparación para un nuevo ciclo',
        ];

        foreach ($etapas as $nombre) {
            EtapaProductiva::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
