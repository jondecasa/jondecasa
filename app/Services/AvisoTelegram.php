<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Avisos al dueño de la web a través de su bot de Telegram. */
class AvisoTelegram
{
    /** Último fallo, ya sin el token, para poder enseñarlo por consola. */
    public ?string $error = null;

    public function configurado(): bool
    {
        return config('services.telegram.token') && config('services.telegram.chat_id');
    }

    /** Nunca lanza: un aviso que falla no puede estropear una venta. */
    public function enviar(string $texto): bool
    {
        if (!$this->configurado()) {
            return false;
        }

        $respuesta = $this->llamar('sendMessage', [
            'chat_id' => config('services.telegram.chat_id'),
            'text' => $texto,
        ]);

        return $respuesta !== null;
    }

    /** @return mixed el "result" de la API, o null si ha fallado */
    public function llamar(string $metodo, array $datos = [])
    {
        $token = (string) config('services.telegram.token');
        $this->error = null;

        try {
            $respuesta = Http::connectTimeout(3)->timeout(5)
                ->post("https://api.telegram.org/bot{$token}/{$metodo}", $datos);

            if ($respuesta->json('ok') === true) {
                return $respuesta->json('result');
            }

            $this->error = $respuesta->status().' '.$respuesta->json('description');
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }

        // El token va en la dirección y los errores de conexión la repiten: que no llegue al log.
        $this->error = str_replace($token, '***', $this->error);
        Log::warning('Telegram: no se ha podido completar '.$metodo.': '.$this->error);

        return null;
    }
}
