<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Facturas extends Model
{
    public function cliente(){
        return $this->belongsTo(Clientes::class, 'clientes_id', 'id');
    }
    
    public function formaPago(){
        return $this->belongsTo(FormaPagos::class, 'formaPagos_id', 'id');
    }
    
    public function moneda(){
        return $this->belongsTo(Monedas::class, 'monedas_id', 'id');
    }
    
    public function detalle(){
        return $this->hasMany(FacturasDetalle::class);
    }
}
