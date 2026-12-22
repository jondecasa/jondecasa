<?php

namespace App\Services\Loteria;

use Stripe\StripeClient;

/** Envoltorio de Stripe Checkout (permite sustituirlo en los tests). */
class PasarelaStripe
{
    public function crearSesion(array $parametros, string $claveIdempotencia)
    {
        return $this->cliente()->checkout->sessions->create($parametros, [
            'idempotency_key' => $claveIdempotencia,
        ]);
    }

    public function obtenerSesion(string $id)
    {
        return $this->cliente()->checkout->sessions->retrieve($id);
    }

    private function cliente(): StripeClient
    {
        return new StripeClient(config('services.stripe.secret'));
    }
}
