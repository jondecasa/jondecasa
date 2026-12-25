<?php

namespace App\Services\Loteria;

use Illuminate\Support\Facades\Cache;

/** Premios principales de cada año: datos públicos que se muestran sin código. */
class Gordos
{
    /** @return array<int, string> año => número del Gordo, del más reciente al más antiguo */
    public static function porAnio(HistoricoLoteria $historico): array
    {
        $gordos = [];

        foreach (self::principales($historico) as $anio => $premios) {
            if (isset($premios[EstadisticasNumero::GORDO])) {
                $gordos[$anio] = $premios[EstadisticasNumero::GORDO]['numeros'][0];
            }
        }

        return $gordos;
    }

    /** @return array{anio: int, premios: array<string, array{numeros: string[], decimo: ?int}>}|null */
    public static function ultimoSorteo(HistoricoLoteria $historico): ?array
    {
        $principales = self::principales($historico);
        $anio = array_key_first($principales);

        return $anio ? ['anio' => $anio, 'premios' => $principales[$anio]] : null;
    }

    /** Del año más reciente al más antiguo y, dentro de cada uno, del Gordo al quinto. */
    private static function principales(HistoricoLoteria $historico): array
    {
        $periodo = $historico->periodo();

        if (!$periodo) {
            return [];
        }

        // La clave lleva el periodo: al cargar un sorteo nuevo se recalcula sola.
        return Cache::remember("loteria.principales.{$periodo[0]}.{$periodo[1]}", now()->addDay(), function () use ($historico) {
            $anios = [];

            foreach ($historico->premios() as $premio) {
                $puesto = array_search($premio['premio'], EstadisticasNumero::PRINCIPALES, true);

                if ($puesto === false) {
                    continue;
                }

                $anio = (int) $premio['anio'];
                $anios[$anio][$puesto]['numeros'][] = $premio['numero'];

                // El importe va por serie (diez décimos). El menor del grupo es el del premio
                // a secas, sin las terminaciones que algún número pueda acumular.
                if (isset($premio['dinero'])) {
                    $decimo = intdiv($premio['dinero'], 10);
                    $anios[$anio][$puesto]['decimo'] = min($anios[$anio][$puesto]['decimo'] ?? $decimo, $decimo);
                }
            }

            krsort($anios);

            return array_map(function (array $puestos) {
                ksort($puestos);
                $premios = [];

                foreach ($puestos as $puesto => $grupo) {
                    sort($grupo['numeros'], SORT_STRING);
                    $premios[EstadisticasNumero::PRINCIPALES[$puesto]] = $grupo + ['decimo' => null];
                }

                return $premios;
            }, $anios);
        });
    }
}
