<?php

namespace App\Services\Loteria;

use App\Mail\LoteriaCodigosMail;
use App\Models\LoteriaCodigo;
use App\Models\LoteriaPedido;
use App\Services\AvisoTelegram;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EntregaPedido
{
    /** Fallo del último envío de correo, si lo hubo. */
    public ?\Throwable $errorCorreo = null;

    /**
     * Genera los códigos de una sesión de Checkout pagada. Se puede llamar varias
     * veces (webhook y página de vuelta): solo la primera entrega.
     *
     * @param  object  $sesion  Stripe\Checkout\Session
     * @param  int|null  $cantidad  códigos a generar; por defecto, los del pack
     */
    public function entregar($sesion, ?int $cantidad = null): ?LoteriaPedido
    {
        if (($sesion->payment_status ?? null) !== 'paid') {
            return null;
        }

        $nuevo = false;

        $cantidad ??= config('loteria.codigos_por_pack');

        $pedido = DB::transaction(function () use ($sesion, $cantidad, &$nuevo) {
            $pedido = LoteriaPedido::where('stripe_session_id', $sesion->id)->lockForUpdate()->first();

            if (!$pedido || $pedido->estado === 'pagado' || $pedido->estado === 'reembolsado') {
                return $pedido;
            }

            if ((int) $sesion->amount_total !== $pedido->importe_centimos
                || strtolower($sesion->currency) !== $pedido->moneda) {
                Log::error('Lotería: el importe cobrado no coincide con el pedido', ['pedido' => $pedido->id]);

                return $pedido;
            }

            $pedido->estado = 'pagado';
            $pedido->pagado_at = now();
            $pedido->email = $sesion->customer_details->email ?? null;
            $pedido->stripe_payment_intent = $sesion->payment_intent ?? null;
            $pedido->save();

            for ($i = 0; $i < $cantidad; $i++) {
                $pedido->codigos()->create(['codigo' => LoteriaCodigo::generar()]);
            }

            $nuevo = true;

            return $pedido;
        });

        if ($nuevo) {
            $this->avisar($pedido, $cantidad);
        }

        if ($nuevo && $pedido->email) {
            try {
                Mail::to($pedido->email)->send(new LoteriaCodigosMail($pedido));
            } catch (\Throwable $e) {
                // Los códigos ya se ven en la página del pedido: el correo no puede tumbar la entrega.
                report($e);
                $this->errorCorreo = $e;
            }
        }

        return $pedido;
    }

    /** Aviso de la venta por Telegram. Sin correo del comprador ni códigos: se ven en el panel. */
    private function avisar(LoteriaPedido $pedido, int $cantidad): void
    {
        $prueba = str_starts_with($pedido->stripe_session_id, 'prueba_');

        app(AvisoTelegram::class)->enviar(sprintf(
            "%s: %d códigos por %s €. Pedido #%d.\n%s",
            $prueba ? 'PRUEBA de compra de lotería' : 'Nueva compra de lotería',
            $cantidad,
            number_format($pedido->importe_centimos / 100, 2, ',', '.'),
            $pedido->id,
            route('loteria.codigos')
        ));
    }
}
