<?php

namespace App\Services\Loteria;

use Illuminate\Support\Facades\Cache;

/** Número del Gordo de cada año: dato público que se muestra sin código. */
class Gordos
{
    /** @return array<int, string> año => número, del más reciente al más antiguo */
    public static function porAnio(HistoricoLoteria $historico): array
    {
        $periodo = $historico->periodo();

        if (!$periodo) {
            return [];
        }

        // La clave lleva el periodo: al cargar un sorteo nuevo se recalcula sola.
        return Cache::remember("loteria.gordos.{$periodo[0]}.{$periodo[1]}", now()->addDay(), function () use ($historico) {
            $gordos = [];

            foreach ($historico->premios() as $premio) {
                if ($premio['premio'] === EstadisticasNumero::GORDO) {
                    $gordos[(int) $premio['anio']] = $premio['numero'];
                }
            }

            krsort($gordos);

            return $gordos;
        });
    }
}
