<?php

namespace Tests\Feature;

use App\Models\Clientes;
use App\Models\Facturas;
use App\Models\FacturasDetalle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacturaPdfTest extends TestCase
{
    use RefreshDatabase;

    private function factura(): Facturas
    {
        $cliente = Clientes::create(['nombre' => 'Obras/Reformas S.L.', 'dni' => 'B12345674', 'direccion' => 'Calle Mayor 1']);

        $factura = new Facturas();
        $factura->numFactura = '20261200001';
        $factura->clientes_id = $cliente->id;
        $factura->fecha = '2026-12-25';
        $factura->base = 1000;
        $factura->iva = 21;
        $factura->retencion = 15;
        $factura->total = 1060;
        $factura->observaciones = "Primera línea\n<b>segunda</b>";
        $factura->save();

        $linea = new FacturasDetalle();
        $linea->facturas_id = $factura->id;
        $linea->concepto = 'Desarrollo web';
        $linea->cantidad = 1;
        $linea->importe = 1000;
        $linea->total = 1000;
        $linea->save();

        return $factura;
    }

    public function test_se_descarga_el_pdf_de_una_factura(): void
    {
        $factura = $this->factura();
        $this->actingAs(User::factory()->create());

        // La barra del nombre del cliente no puede llegar al nombre del archivo.
        $respuesta = $this->post("/facturas/exportar/{$factura->id}")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('20261200001_Obras-Reformas S.L..pdf');

        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
        $this->post('/facturas/exportar/999999')->assertNotFound();
    }

    public function test_borrar_una_factura_borra_sus_lineas_y_ningun_cliente(): void
    {
        $factura = $this->factura();
        $otra = $this->factura();
        $this->actingAs(User::factory()->create());

        $this->delete("/facturas/{$factura->id}")->assertRedirect(route('facturas.index'));

        $this->assertDatabaseMissing('facturas', ['id' => $factura->id]);
        $this->assertDatabaseMissing('facturas_detalle', ['facturas_id' => $factura->id]);
        $this->assertDatabaseHas('facturas', ['id' => $otra->id]);
        $this->assertDatabaseHas('facturas_detalle', ['facturas_id' => $otra->id]);
        $this->assertSame(2, Clientes::count());

        $this->delete('/facturas/999999')->assertNotFound();
    }

    public function test_la_factura_desglosa_los_importes(): void
    {
        $factura = $this->factura()->load('cliente', 'detalle', 'formaPago', 'moneda');

        $this->view('facturas.exportar', compact('factura'))
            ->assertSeeInOrder(['Base imponible', "1.000,00\u{00A0}€", 'IVA (21 %)', "210,00\u{00A0}€",
                'Retención IRPF (15 %)', "-150,00\u{00A0}€", 'Total', "1.060,00\u{00A0}€"], false)
            ->assertSee("Primera línea<br />\n&lt;b&gt;segunda&lt;/b&gt;", false);
    }
}
