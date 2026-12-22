<?php

namespace App\Services\Loteria;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Histórico leído de la tabla `loteria` (numero, dinero, puesto, anio).
 *
 * `puesto` viene vacío en los datos, así que el premio se deduce del orden de
 * los importes de cada año. Las filas con dinero 0 son basura de la importación.
 */
class HistoricoTabla implements HistoricoLoteria
{
    public function disponible(): bool
    {
        return Schema::hasTable('loteria') && DB::table('loteria')->where('dinero', '>', 0)->exists();
    }

    public function periodo(): ?array
    {
        if (!$this->disponible()) {
            return null;
        }

        $fila = DB::table('loteria')->where('dinero', '>', 0)
            ->selectRaw('MIN(anio) as desde, MAX(anio) as hasta')->first();

        return [(int) $fila->desde, (int) $fila->hasta];
    }

    public function premios(): iterable
    {
        // Importes distintos de cada año, de mayor a menor.
        $importes = DB::table('loteria')->select('anio', 'dinero')->where('dinero', '>', 0)
            ->distinct()->orderByDesc('dinero')->get()
            ->groupBy('anio')
            ->map(fn ($filas) => $filas->pluck('dinero')->map(fn ($d) => (int) $d)->all());

        // Una entrada por número y año. Varias filas son varios premios (p. ej. pedrea y
        // terminación): el puesto lo marca el mayor y el importe es la suma.
        $filas = DB::table('loteria')
            ->select('anio', 'numero')->selectRaw('MAX(dinero) as mayor, SUM(dinero) as total')
            ->where('dinero', '>', 0)
            ->groupBy('anio', 'numero')
            ->cursor();

        foreach ($filas as $fila) {
            $mayor = (int) $fila->mayor;
            $delAnio = $importes[$fila->anio];
            $puesto = array_search($mayor, $delAnio, true);

            yield [
                'anio' => (int) $fila->anio,
                'numero' => str_pad($fila->numero, config('loteria.cifras'), '0', STR_PAD_LEFT),
                'premio' => EstadisticasNumero::PRINCIPALES[$puesto]
                    ?? ($mayor === end($delAnio) ? 'Pedrea, centena o terminación' : 'Aproximación'),
                'dinero' => (int) $fila->total,
            ];
        }
    }
}
