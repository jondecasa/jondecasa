<?php

namespace Tests\Feature;

use App\Models\Clientes;
use App\Models\Facturas;
use App\Models\FacturasDetalle;
use App\Models\Proyectos;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BorradoPanelTest extends TestCase
{
    use RefreshDatabase;

    private Clientes $cliente;
    private Proyectos $proyecto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cliente = Clientes::create(['nombre' => 'Talleres Ejemplo', 'dni' => 'B12345674']);
        $this->proyecto = Proyectos::create(['clientes_id' => $this->cliente->id, 'proyecto' => 'Web nueva']);
        $this->actingAs(User::factory()->create());
    }

    public function test_las_papeleras_piden_confirmacion(): void
    {
        foreach (['/clientes' => 'el cliente Talleres Ejemplo', '/proyectos' => 'el proyecto Web nueva'] as $ruta => $que) {
            $this->get($ruta)
                ->assertOk()
                ->assertSee('data-confirmar="'.$que.'"', false)
                ->assertSee('id="confirmar-borrado"', false);
        }
    }

    public function test_borrar_un_proyecto_borra_el_proyecto_y_ningun_cliente(): void
    {
        // El cliente y el proyecto comparten número: así se borraba el que no era.
        $this->assertSame($this->cliente->id, $this->proyecto->id);

        $this->delete("/proyectos/{$this->proyecto->id}")->assertRedirect(route('proyectos.index'));

        $this->assertDatabaseMissing('proyectos', ['id' => $this->proyecto->id]);
        $this->assertDatabaseHas('clientes', ['id' => $this->cliente->id]);
    }

    public function test_lo_que_aparece_en_facturas_no_se_borra_y_se_avisa(): void
    {
        $factura = new Facturas();
        $factura->clientes_id = $this->cliente->id;
        $factura->save();
        $linea = new FacturasDetalle();
        $linea->facturas_id = $factura->id;
        $linea->proyectos_id = $this->proyecto->id;
        $linea->save();

        $this->delete("/proyectos/{$this->proyecto->id}")->assertSessionHasErrors();
        $this->delete("/clientes/{$this->cliente->id}")->assertSessionHasErrors();

        $this->assertDatabaseHas('proyectos', ['id' => $this->proyecto->id]);
        $this->assertDatabaseHas('clientes', ['id' => $this->cliente->id]);
    }

    public function test_un_cliente_sin_facturas_ni_proyectos_se_borra(): void
    {
        $suelto = Clientes::create(['nombre' => 'Sin nada']);

        $this->delete("/clientes/{$suelto->id}")->assertRedirect(route('clientes.index'));

        $this->assertDatabaseMissing('clientes', ['id' => $suelto->id]);
        $this->assertDatabaseHas('clientes', ['id' => $this->cliente->id]);
    }
}
