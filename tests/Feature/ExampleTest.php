<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitados_son_redirigidos_al_login(): void
    {
        $response = $this->get('/');

        $response->assertStatus(302);
        $response->assertRedirect(route('login'));
    }

    public function test_usuario_autenticado_puede_acceder_al_inventario(): void
    {
        $this->seed();

        $usuario = Usuario::first();

        $response = $this->actingAs($usuario)->get('/inventario');

        $response->assertStatus(200);
    }
}
