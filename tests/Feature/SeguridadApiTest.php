<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SeguridadApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_token_devuelve_401(): void
    {
        $this->getJson('/api/fincas')
            ->assertUnauthorized();
    }

    public function test_login_correcto_genera_token(): void
    {
        $user = User::factory()->create([
            'rol' => 'admin',
            'password' => 'password123',
        ]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'user',
                ],
            ])
            ->assertJsonPath('data.user.rol', 'admin');

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_incorrecto_devuelve_401(): void
    {
        $user = User::factory()->create([
            'password' => 'password123',
        ]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'incorrecta',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Credenciales inválidas');
    }

    public function test_login_valida_campos_obligatorios(): void
    {
        $this->postJson('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_consulta_puede_listar_fincas(): void
    {
        Sanctum::actingAs(
            User::factory()->create(['rol' => 'consulta'])
        );

        $this->getJson('/api/fincas')
            ->assertOk();
    }

    public function test_consulta_no_puede_crear_fincas(): void
    {
        Sanctum::actingAs(
            User::factory()->create(['rol' => 'consulta'])
        );

        $this->postJson('/api/fincas', [])
            ->assertForbidden()
            ->assertJsonPath(
                'message',
                'No tiene permisos para realizar esta acción'
            );
    }

    public function test_operador_puede_crear_fincas(): void
    {
        Sanctum::actingAs(
            User::factory()->create(['rol' => 'operador'])
        );

        $this->postJson('/api/fincas', [
            'nombre' => 'Finca Operador',
            'codigo' => 'FIN-OP',
            'ubicacion' => 'San Carlos',
            'area_total_ha' => 50,
        ])->assertCreated();
    }

    public function test_operador_no_puede_eliminar_fincas(): void
    {
        Sanctum::actingAs(
            User::factory()->create(['rol' => 'operador'])
        );

        $finca = Finca::create([
            'nombre' => 'Finca Prueba',
            'codigo' => 'FIN-SEG',
            'ubicacion' => 'San Carlos',
            'area_total_ha' => 50,
            'estado' => 'activa',
            'fecha_registro' => now()->toDateString(),
        ]);

        $this->deleteJson("/api/fincas/{$finca->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('fincas', [
            'id' => $finca->id,
            'estado' => 'activa',
        ]);
    }

    public function test_admin_puede_eliminar_fincas(): void
    {
        Sanctum::actingAs(
            User::factory()->create(['rol' => 'admin'])
        );

        $finca = Finca::create([
            'nombre' => 'Finca Admin',
            'codigo' => 'FIN-ADM',
            'ubicacion' => 'San Carlos',
            'area_total_ha' => 50,
            'estado' => 'activa',
            'fecha_registro' => now()->toDateString(),
        ]);

        $this->deleteJson("/api/fincas/{$finca->id}")
            ->assertOk();

        $this->assertDatabaseHas('fincas', [
            'id' => $finca->id,
            'estado' => 'inactiva',
        ]);
    }

    public function test_me_devuelve_usuario_autenticado(): void
    {
        $user = User::factory()->create([
            'rol' => 'admin',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.rol', 'admin');
    }

    public function test_logout_revoca_el_token(): void
    {
        $user = User::factory()->create([
            'rol' => 'admin',
        ]);

        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertUnauthorized();
    }

    public function test_rate_limiting_login_devuelve_429(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => 'inexistente@pinera.test',
                'password' => 'incorrecta',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/login', [
            'email' => 'inexistente@pinera.test',
            'password' => 'incorrecta',
        ])->assertStatus(429);
    }

    public function test_rate_limiting_api_devuelve_429(): void
    {
        Sanctum::actingAs(
            User::factory()->create(['rol' => 'admin'])
        );

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/me')
                ->assertOk();
        }

        $this->getJson('/api/me')
            ->assertStatus(429);
    }
}
