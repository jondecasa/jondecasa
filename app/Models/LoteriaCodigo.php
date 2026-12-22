<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoteriaCodigo extends Model
{
    // Sin 0/O ni 1/I para que no se confundan al copiarlos a mano.
    private const ALFABETO = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected $table = 'loteria_codigos';

    protected $fillable = ['codigo'];

    protected $casts = [
        'consultado_at' => 'datetime',
    ];

    public function pedido()
    {
        return $this->belongsTo(LoteriaPedido::class, 'pedido_id');
    }

    /** Código nuevo con formato XXXX-XXXX-XXXX. */
    public static function generar(): string
    {
        do {
            $caracteres = '';
            for ($i = 0; $i < 12; $i++) {
                $caracteres .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
            }
            $codigo = implode('-', str_split($caracteres, 4));
        } while (static::where('codigo', $codigo)->exists());

        return $codigo;
    }

    /** Acepta el código en minúsculas, con espacios o sin guiones. */
    public static function normalizar(string $codigo): string
    {
        $limpio = preg_replace('/[^A-Z0-9]/', '', strtoupper($codigo));

        return implode('-', str_split($limpio, 4));
    }
}
