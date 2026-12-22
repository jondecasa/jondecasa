<?php

namespace App\Console\Commands;

use App\Jobs\GenerarCodigosPrueba;
use App\Services\Loteria\EntregaPedido;
use Illuminate\Console\Command;

class LoteriaPrueba extends Command
{
    protected $signature = 'loteria:prueba
        {email? : Destinatario; si falta, LOTERIA_EMAIL_PRUEBA}
        {--codigos=3 : Cuántos códigos generar}';

    protected $description = 'Simula una compra pagada y envía los códigos por correo';

    public function handle(EntregaPedido $entrega): int
    {
        $email = (string) ($this->argument('email') ?: config('loteria.email_prueba'));
        $cantidad = (int) $this->option('codigos');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $cantidad < 1 || $cantidad > 50) {
            $this->error('Uso: php artisan loteria:prueba tu@correo.com [--codigos=3] (entre 1 y 50)');

            return self::FAILURE;
        }

        // El job usa esta misma instancia: así se puede saber si el correo falló.
        $this->laravel->instance(EntregaPedido::class, $entrega);

        $pedido = GenerarCodigosPrueba::dispatchSync($email, $cantidad);

        $this->info('Pedido de prueba creado. Códigos:');
        foreach ($pedido->codigos as $codigo) {
            $this->line('  '.$codigo->codigo);
        }
        $this->line('Página del pedido: '.route('loteria.pedido', $pedido->token));

        if ($entrega->errorCorreo) {
            $this->error('El correo NO se ha enviado: '.$entrega->errorCorreo->getMessage());

            return self::FAILURE;
        }

        $this->info('Correo entregado al transporte "'.config('mail.default').'" para '.$email);

        return self::SUCCESS;
    }
}
