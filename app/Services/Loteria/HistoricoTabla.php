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
    private const PRINCIPALES = [EstadisticasNumero::GORDO, '2.º premio', '3.er premio', '4.º premio', '5.º premio'];

    public function disponible(): bool
    {
        return Schema::hasTable('loteria') && DB::table('loteria')->where('dinero', '>', 0)->exists();
    }

    public function premios(): iterable
    {
        // Importes distintos de cada año, de mayor a menor.
        $importes = DB::table('loteria')->select('anio', 'dinero')->where('dinero', '>', 0)
            ->distinct()->orderByDesc('dinero')->get()
            ->groupBy('anio')
            ->map(fn ($filas) => $filas->pluck('dinero')->map(fn ($d) => (int) $d)->all());

        // Una fila por número y año: hay importaciones con filas repetidas.
        $filas = DB::table('loteria')
            ->select('anio', 'numero')->selectRaw('MAX(dinero) as dinero')
            ->where('dinero', '>', 0)
            ->groupBy('anio', 'numero')
            ->cursor();

        foreach ($filas as $fila) {
            $dinero = (int) $fila->dinero;
            $delAnio = $importes[$fila->anio];
            $puesto = array_search($dinero, $delAnio, true);

            yield [
                'anio' => (int) $fila->anio,
                'numero' => str_pad($fila->numero, config('loteria.cifras'), '0', STR_PAD_LEFT),
                'premio' => self::PRINCIPALES[$puesto]
                    ?? ($dinero === end($delAnio) ? 'Pedrea, centena o terminación' : 'Aproximación'),
                'dinero' => $dinero,
            ];
        }
    }
}
