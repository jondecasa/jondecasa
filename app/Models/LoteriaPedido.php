<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoteriaPedido extends Model
{
    protected $table = 'loteria_pedidos';

    protected $fillable = ['token', 'stripe_session_id', 'importe_centimos', 'moneda', 'estado'];

    protected $casts = [
        'importe_centimos' => 'integer',
        'pagado_at' => 'datetime',
    ];

    public function codigos()
    {
        return $this->hasMany(LoteriaCodigo::class, 'pedido_id');
    }

    public function pagado(): bool
    {
        return $this->estado === 'pagado';
    }
}
