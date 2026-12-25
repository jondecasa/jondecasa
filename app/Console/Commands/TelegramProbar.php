<?php

namespace App\Console\Commands;

use App\Services\AvisoTelegram;
use Illuminate\Console\Command;

class TelegramProbar extends Command
{
    protected $signature = 'telegram:probar';

    protected $description = 'Dice qué chat_id usar y manda un mensaje de prueba por Telegram';

    public function handle(AvisoTelegram $telegram)
    {
        if (!config('services.telegram.token')) {
            $this->error('Falta TELEGRAM_BOT_TOKEN en .env (te lo da @BotFather). Después: php artisan optimize');

            return self::FAILURE;
        }

        if ($telegram->configurado()) {
            if (!$telegram->enviar('Prueba de jondecasa.com: aquí llegarán los avisos de compra.')) {
                $this->error('No se ha enviado: '.$telegram->error);

                return self::FAILURE;
            }

            $this->info('Mensaje enviado. Míralo en Telegram.');

            return self::SUCCESS;
        }

        // Sin chat_id: se saca de los mensajes que ha recibido el bot.
        $mensajes = $telegram->llamar('getUpdates');

        if ($mensajes === null) {
            $this->error('Telegram ha respondido: '.$telegram->error);

            return self::FAILURE;
        }

        $chats = collect($mensajes)->pluck('message.chat')->filter()->unique('id');

        if ($chats->isEmpty()) {
            $this->warn('El bot no tiene mensajes. Ábrelo en Telegram, pulsa Iniciar, escríbele algo y repite.');

            return self::FAILURE;
        }

        $this->table(['chat_id', 'Nombre'], $chats->map(fn ($c) => [
            $c['id'], $c['username'] ?? $c['title'] ?? $c['first_name'] ?? '',
        ])->values()->all());
        $this->info('Pon el tuyo en .env como TELEGRAM_CHAT_ID, ejecuta php artisan optimize y repite este comando.');

        return self::SUCCESS;
    }
}
