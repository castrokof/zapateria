<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Cliente;
use App\Models\Orden;
use App\Models\User;
use App\Support\WhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrdenTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['rol' => 'admin']);
        $this->actingAs($this->user);
    }

    private function crearOrden(array $extra = []): Orden
    {
        $this->post('/trabajos', array_merge([
            'nombre' => 'nally ospina',
            'telefono' => '312 700 0000',
            'fecha_recibido' => '2026-12-07',
            'fecha_entrega' => '2026-12-09',
            'hora_entrega' => '16:00',
            'items' => [
                ['cantidad' => 3, 'descripcion' => 'Pares zapatos pegar y coser', 'precio' => '65.000'],
                ['cantidad' => 1, 'descripcion' => '', 'precio' => ''], // fila vacía se ignora
            ],
            'abono' => '30.000',
            'metodo' => 'efectivo',
        ], $extra))->assertSessionHasNoErrors();

        return Orden::latest('id')->first();
    }

    public function test_crea_remision_con_abono_y_saldo(): void
    {
        $orden = $this->crearOrden();

        $this->assertSame(5244, $orden->numero); // sigue la libreta física
        $this->assertSame(65000, $orden->total);
        $this->assertSame(30000, $orden->abonado);
        $this->assertSame(35000, $orden->saldo);
        $this->assertCount(1, $orden->items);
        $this->assertSame('Nally Ospina', $orden->cliente->nombre);
        $this->assertSame('573127000000', $orden->cliente->telefono_whatsapp);

        $this->assertSame(5245, $this->crearOrden()->numero);
        $this->assertSame(1, Cliente::count(), 'el cliente se reutiliza por teléfono');
    }

    public function test_paginas_principales_cargan(): void
    {
        $orden = $this->crearOrden();

        foreach (['/', '/trabajos', '/trabajos/nuevo', '/calendario', '/clientes', '/ajustes',
            "/trabajos/{$orden->id}", "/trabajos/{$orden->id}/editar", "/clientes/{$orden->cliente_id}",
            '/trabajos?estado=atrasados', '/calendario?mes=2026-12&dia=2026-12-09'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_mensaje_whatsapp_incluye_remision_e_invitacion(): void
    {
        $orden = $this->crearOrden();
        $msg = WhatsApp::mensaje($orden, 'remision');

        $this->assertStringContainsString('Remisión N° 5244', $msg);
        $this->assertStringContainsString('Saldo: $35.000', $msg);
        $this->assertStringContainsString('miércoles 9 de diciembre de 2026', $msg);
        $this->assertStringContainsString(route('publico.remision', $orden->token), $msg);
        $this->assertStringContainsString(route('publico.google', $orden->token), $msg);
        $this->assertStringContainsString(route('publico.ics', $orden->token), $msg);
        $this->assertStringStartsWith('https://wa.me/573127000000?text=', WhatsApp::link($orden->cliente->telefono, $msg));
    }

    public function test_remision_publica_e_ics_sin_login(): void
    {
        $orden = $this->crearOrden();
        auth()->logout();

        $this->get("/r/{$orden->token}")->assertOk()->assertSee('5244')->assertSee('$35.000');
        $this->get("/r/{$orden->token}/calendario")->assertRedirectContains('calendar.google.com');

        $ics = $this->get("/r/{$orden->token}/entrega.ics")->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->getContent();
        $this->assertStringContainsString('BEGIN:VEVENT', $ics);
        $this->assertStringContainsString('DTSTART:20261209T210000Z', $ics); // 4 p. m. Bogotá
        foreach (explode("\r\n", $ics) as $linea) {
            $this->assertLessThanOrEqual(75, strlen($linea));
        }

        $this->get('/r/token-invalido')->assertNotFound();
        $this->get("/trabajos/{$orden->id}")->assertRedirect('/login');
    }

    public function test_abonos_estados_y_entrega_cobrando_saldo(): void
    {
        $orden = $this->crearOrden();

        $this->post("/trabajos/{$orden->id}/abonos", ['valor' => '99.000', 'metodo' => 'nequi'])->assertSessionHasErrors('valor');
        $this->post("/trabajos/{$orden->id}/abonos", ['valor' => '5.000', 'metodo' => 'nequi'])->assertSessionHasNoErrors();
        $this->assertSame(30000, $orden->fresh()->saldo);

        $this->patch("/trabajos/{$orden->id}/estado", ['estado' => 'listo'])
            ->assertRedirect(route('ordenes.show', [$orden, 'whatsapp' => 'listo']));

        $this->patch("/trabajos/{$orden->id}/estado", ['estado' => 'entregado', 'cobrar_saldo' => 1, 'metodo' => 'efectivo']);
        $orden->refresh();
        $this->assertSame('entregado', $orden->estado);
        $this->assertSame(0, $orden->saldo);
        $this->assertNotNull($orden->entregado_at);
    }

    public function test_feed_calendario_protegido_por_token(): void
    {
        $this->crearOrden();
        auth()->logout();

        $this->get('/calendario/feed/otro.ics')->assertNotFound();
        $this->get('/calendario/feed/'.Ajuste::feedToken().'.ics')->assertOk()->assertSee('Entrega #5244', false);
    }

    public function test_editar_orden_recalcula_total(): void
    {
        $orden = $this->crearOrden();
        $this->put("/trabajos/{$orden->id}", [
            'nombre' => 'Nally Ospina', 'telefono' => '3127000000',
            'fecha_recibido' => '2026-12-07', 'fecha_entrega' => '2026-12-10',
            'items' => [['cantidad' => 3, 'descripcion' => 'Pegar y coser', 'precio' => '70000'], ['cantidad' => 1, 'descripcion' => 'Tapas', 'precio' => '10000']],
        ])->assertSessionHasNoErrors();

        $orden->refresh();
        $this->assertSame(80000, $orden->total);
        $this->assertSame(50000, $orden->saldo);
    }

    public function test_ajustes_del_negocio(): void
    {
        $this->put('/ajustes', [
            'nombre' => 'Mi Zapatería', 'direccion' => 'Calle 1', 'ciudad' => 'Cali', 'telefono' => '3126036242',
            'hora_entrega' => '17:00', 'consecutivo_inicial' => 9000, 'dias_cerrado' => [6],
        ])->assertSessionHasNoErrors();

        $this->assertSame('Mi Zapatería', Ajuste::get('nombre'));
        $this->assertSame(9000, Orden::siguienteNumero());
    }
}
