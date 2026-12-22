<?php

namespace App\Mail;

use App\Models\LoteriaPedido;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class LoteriaCodigosMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public LoteriaPedido $pedido)
    {
    }

    public function build()
    {
        return $this->subject('Tus códigos de consulta')->view('mails.loteriaCodigos');
    }
}
