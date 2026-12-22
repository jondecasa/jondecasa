<?php

namespace App\Http\Controllers;

use App\Models\LoteriaCodigo;
use App\Models\LoteriaPedido;
use App\Services\Loteria\EntregaPedido;
use App\Services\Loteria\EstadisticasNumero;
use App\Services\Loteria\HistoricoLoteria;
use App\Services\Loteria\PasarelaStripe;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LoteriaController extends Controller
{
    /**
     * Solo se vende con el interruptor activo y Stripe configurado. Con una clave
     * real, además, tiene que existir el histórico que se está vendiendo.
     */
    public static function ventaDisponible(): bool
    {
        $clave = (string) config('services.stripe.secret');

        return config('loteria.venta_activa')
            && $clave !== ''
            // En producción nunca con claves de prueba: se "compraría" gratis con la tarjeta de test.
            && (Str::startsWith($clave, ['sk_test_', 'rk_test_'])
                ? !app()->environment('production')
                : app(HistoricoLoteria::class)->disponible());
    }

    public function comprar(Request $request, PasarelaStripe $pasarela)
    {
        if (!self::ventaDisponible()) {
            return back()->withErrors(['compra' => 'La venta de códigos todavía no está abierta.']);
        }

        $request->validate(['acepto' => 'accepted'], [
            'acepto.accepted' => 'Tienes que aceptar la entrega inmediata de los códigos para comprar.',
        ]);

        $pedido = LoteriaPedido::create([
            'token' => (string) Str::uuid(),
            'importe_centimos' => config('loteria.precio_centimos'),
            'moneda' => config('loteria.moneda'),
            'estado' => 'pendiente',
        ]);

        try {
            $sesion = $pasarela->crearSesion([
                'mode' => 'payment',
                'locale' => 'es',
                // La cuenta de Stripe es compartida: sin esto saldría el nombre de la otra web.
                'branding_settings' => ['display_name' => 'jondecasa.com'],
                'payment_intent_data' => ['statement_descriptor_suffix' => 'JONDECASA'],
                'client_reference_id' => 'loteria-'.$pedido->id,
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => $pedido->moneda,
                        'unit_amount' => $pedido->importe_centimos,
                        'product_data' => [
                            'name' => 'Pack de '.config('loteria.codigos_por_pack').' códigos de consulta',
                            'description' => 'Consulta del histórico de la Lotería de Navidad. No son décimos ni participaciones.',
                        ],
                    ],
                ]],
                'success_url' => route('loteria.pedido', $pedido->token).'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => url()->previous(),
            ], 'loteria-pedido-'.$pedido->token);
        } catch (\Throwable $e) {
            report($e);
            $pedido->delete();

            return back()->withErrors(['compra' => 'No se ha podido iniciar el pago. Inténtalo de nuevo.']);
        }

        $pedido->update(['stripe_session_id' => $sesion->id]);

        return redirect()->away($sesion->url, 303);
    }

    public function pedido(Request $request, $token, PasarelaStripe $pasarela, EntregaPedido $entrega)
    {
        $pedido = LoteriaPedido::where('token', $token)->firstOrFail();

        // Por si el comprador vuelve antes de que llegue el webhook.
        if ($pedido->estado === 'pendiente' && $pedido->stripe_session_id
            && $request->query('session_id') === $pedido->stripe_session_id) {
            try {
                $entrega->entregar($pasarela->obtenerSesion($pedido->stripe_session_id));
                $pedido->refresh();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // La URL da acceso a los códigos: que no se indexe ni se filtre como referrer.
        return response()->view('loteria.pedido', compact('pedido'))->withHeaders([
            'X-Robots-Tag' => 'noindex, nofollow',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function formulario()
    {
        return view('loteria.consultar', ['resultado' => null]);
    }

    public function consultar(Request $request, HistoricoLoteria $historico)
    {
        $cifras = config('loteria.cifras');

        $datos = $request->validate([
            'codigo' => 'required|string|max:30',
            'numero' => 'required|digits:'.$cifras,
        ], [], ['codigo' => 'código', 'numero' => 'número']);

        $codigo = LoteriaCodigo::where('codigo', LoteriaCodigo::normalizar($datos['codigo']))->first();

        if (!$codigo || !$codigo->pedido->pagado()) {
            return back()->withInput()->withErrors(['codigo' => 'El código no es válido.']);
        }

        // Sin histórico no se gasta el código.
        if (!$historico->disponible()) {
            return back()->withInput()->withErrors([
                'codigo' => 'El histórico todavía no está cargado. Tu código sigue sin usar.',
            ]);
        }

        // Actualización condicional: dos peticiones a la vez no pueden usar el mismo código.
        LoteriaCodigo::whereKey($codigo->id)->whereNull('numero_consultado')->update([
            'numero_consultado' => $datos['numero'],
            'consultado_at' => now(),
        ]);
        $codigo->refresh();

        if ($codigo->numero_consultado !== $datos['numero']) {
            return back()->withInput()->withErrors([
                'codigo' => 'Este código ya se usó para consultar el número '.$codigo->numero_consultado.'.',
            ]);
        }

        return view('loteria.consultar', [
            'resultado' => EstadisticasNumero::calcular($datos['numero'], $historico->premios()),
        ]);
    }
}
