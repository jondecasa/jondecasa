<?php

namespace App\Http\Controllers;

use App\Models\LoteriaPedido;
use App\Services\Loteria\EntregaPedido;
use Illuminate\Http\Request;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function handle(Request $request, EntregaPedido $entrega)
    {
        $secreto = config('services.stripe.webhook_secret');

        if (!$secreto) {
            return response('Webhook sin configurar', 503);
        }

        try {
            // La firma se comprueba sobre el cuerpo sin tocar.
            $evento = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secreto
            );
        } catch (\UnexpectedValueException | \Stripe\Exception\SignatureVerificationException $e) {
            return response('Firma no válida', 400);
        }

        $objeto = $evento->data->object;

        switch ($evento->type) {
            case 'checkout.session.completed':
            case 'checkout.session.async_payment_succeeded':
                $entrega->entregar($objeto);
                break;

            case 'checkout.session.expired':
            case 'checkout.session.async_payment_failed':
                LoteriaPedido::where('stripe_session_id', $objeto->id)
                    ->where('estado', 'pendiente')
                    ->update(['estado' => 'cancelado']);
                break;

            case 'charge.refunded':
                // Solo un reembolso total invalida los códigos.
                if ($objeto->refunded && $objeto->payment_intent) {
                    LoteriaPedido::where('stripe_payment_intent', $objeto->payment_intent)
                        ->update(['estado' => 'reembolsado']);
                }
                break;
        }

        return response('OK');
    }
}
