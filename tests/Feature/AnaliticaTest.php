<?php

namespace Tests\Feature;

use App\Models\LoteriaPedido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnaliticaTest extends TestCase
{
    use RefreshDatabase;

    public function test_solo_se_mide_en_el_dominio_real()
    {
        $this->get('https://jondecasa.com/politica-privacidad')->assertOk()->assertSee('cloudflareinsights', false);
        $this->get('https://www.jondecasa.com/politica-privacidad')->assertOk()->assertSee('cloudflareinsights', false);
        $this->get('http://localhost/politica-privacidad')->assertOk()->assertDontSee('cloudflareinsights', false);
    }

    public function test_la_pagina_del_pedido_no_se_envia_a_la_analitica()
    {
        $pedido = LoteriaPedido::create([
            'token' => (string) Str::uuid(),
            'stripe_session_id' => 'prueba_analitica',
            'importe_centimos' => 0,
            'moneda' => 'eur',
            'estado' => 'pendiente',
        ]);

        $this->get('https://jondecasa.com/loteria/pedido/'.$pedido->token)
            ->assertOk()
            ->assertDontSee('cloudflareinsights', false)
            ->assertSee('<meta name="referrer" content="origin">', false);
    }
}
