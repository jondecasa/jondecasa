<?php

namespace App\Jobs;

use App\Models\LoteriaPedido;
use App\Services\Loteria\EntregaPedido;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Str;

/**
 * Simula una compra pagada, sin pasar por Stripe: crea el pedido, genera los códigos
 * y manda el correo por el mismo camino que una venta real.
 *
 * GenerarCodigosPrueba::dispatchSync('alguien@example.com', 3);
 */
class GenerarCodigosPrueba
{
    use Dispatchable;

    public function __construct(public string $email, public int $cantidad = 3)
    {
    }

    public function handle(EntregaPedido $entrega): LoteriaPedido
    {
        // El prefijo "prueba_" y el importe 0 los distinguen de las ventas.
        $pedido = LoteriaPedido::create([
            'token' => (string) Str::uuid(),
            'stripe_session_id' => 'prueba_'.Str::uuid(),
            'importe_centimos' => 0,
            'moneda' => config('loteria.moneda'),
            'estado' => 'pendiente',
        ]);

        // La misma forma que la sesión de Checkout que manda Stripe al pagar.
        return $entrega->entregar((object) [
            'id' => $pedido->stripe_session_id,
            'payment_status' => 'paid',
            'amount_total' => 0,
            'currency' => $pedido->moneda,
            'customer_details' => (object) ['email' => $this->email],
            'payment_intent' => null,
        ], $this->cantidad);
    }
}
