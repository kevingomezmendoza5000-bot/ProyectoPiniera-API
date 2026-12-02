<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Solo para pruebas: la misma contraseña en los tres usuarios
        $password = Hash::make('password123');

        $usuarios = [
            ['name' => 'Administrador', 'email' => 'admin@pinera.test', 'rol' => 'admin'],
            ['name' => 'Operador', 'email' => 'operador@pinera.test', 'rol' => 'operador'],
            ['name' => 'Consulta', 'email' => 'consulta@pinera.test', 'rol' => 'consulta'],
        ];

        foreach ($usuarios as $usuario) {
            DB::table('users')->insert([
                'name' => $usuario['name'],
                'email' => $usuario['email'],
                'password' => $password,
                'rol' => $usuario['rol'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
