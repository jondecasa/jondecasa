<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RutasNoValidasTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_fichas_que_no_existen_no_quedan_en_blanco(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['/clientes/651561', '/facturas/651561', '/proyectos/651561', '/posts/651561', '/esto-no-existe'] as $ruta) {
            $this->get($ruta)->assertNotFound()->assertSee('Aquí no hay nada');
        }
    }

    public function test_abrir_una_ruta_de_formulario_muestra_la_misma_pagina(): void
    {
        foreach (['/contacto', '/loteria/comprar'] as $ruta) {
            $this->get($ruta)->assertStatus(405)->assertSee('Aquí no hay nada');
        }
    }
}
