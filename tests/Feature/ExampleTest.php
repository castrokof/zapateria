<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitado_es_enviado_al_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_con_usuario_y_contrasena(): void
    {
        User::factory()->create(['usuario' => 'carlos', 'password' => 'secreto123']);

        $this->post('/login', ['usuario' => 'Carlos', 'password' => 'mala'])->assertSessionHasErrors('usuario');
        $this->post('/login', ['usuario' => 'Carlos', 'password' => 'secreto123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }
}
