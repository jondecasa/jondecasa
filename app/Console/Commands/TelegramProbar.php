<?php

namespace App\Console\Commands;

use App\Services\AvisoTelegram;
use Illuminate\Console\Command;

class TelegramProbar extends Command
{
    protected $signature = 'telegram:probar
        {--borrar-webhook : Desconecta el bot de la dirección a la que envía ahora sus mensajes}';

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
        if ($this->option('borrar-webhook')) {
            if ($telegram->llamar('deleteWebhook') === null) {
                $this->error('No se ha podido borrar el webhook: '.$telegram->error);

                return self::FAILURE;
            }

            $this->info('Webhook borrado.');
        }

        $mensajes = $telegram->llamar('getUpdates');

        if ($mensajes === null) {
            $this->error('Telegram ha respondido: '.$telegram->error);
            $this->explicarWebhook($telegram);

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

    /** Con un webhook activo Telegram no deja leer los mensajes: se enseña a dónde apunta. */
    private function explicarWebhook(AvisoTelegram $telegram): void
    {
        $url = $telegram->llamar('getWebhookInfo')['url'] ?? '';

        if ($url === '') {
            return;
        }

        // La dirección puede llevar el token u otra clave: los tramos largos se tapan.
        $partes = parse_url($url);
        $ruta = preg_replace('#[^/]{20,}#', '***', $partes['path'] ?? '');

        $this->line('El bot envía sus mensajes a: '.($partes['host'] ?? '?').$ruta);
        $this->line('Si ya no usas eso: php artisan telegram:probar --borrar-webhook');
        $this->line('Si lo usas, no lo borres: crea otro bot para los avisos y cambia TELEGRAM_BOT_TOKEN.');
    }
}
