<?php

namespace App\Http\Controllers;

use App\Models\LoteriaCodigo;

/** Panel: códigos vendidos, quién los compró y qué número se ha consultado con cada uno. */
class LoteriaCodigosController extends Controller
{
    public function index()
    {
        $codigos = LoteriaCodigo::with('pedido')->orderByDesc('id')->get();

        return view('loteria.codigos', compact('codigos'));
    }
}
