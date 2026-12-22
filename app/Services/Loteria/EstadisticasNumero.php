<?php

namespace App\Services\Loteria;

/** Veces que ha salido un número y sus terminaciones en el histórico. */
class EstadisticasNumero
{
    public const GORDO = 'Gordo';

    public static function calcular(string $numero, iterable $premios): array
    {
        $apariciones = [];
        $terminaciones = [];
        $anios = [];

        // Terminaciones de 1 a 4 cifras; las 5 son el número completo.
        for ($n = 1; $n < strlen($numero); $n++) {
            $terminaciones[$n] = [
                'terminacion' => substr($numero, -$n),
                'gordo' => 0,
                'gordo_ultimo' => null,
                'total' => 0,
            ];
        }

        foreach ($premios as $premio) {
            $anios[] = (int) $premio['anio'];

            if ($premio['numero'] === $numero) {
                $apariciones[] = [
                    'anio' => (int) $premio['anio'],
                    'premio' => $premio['premio'],
                    // El histórico guarda el premio por serie; un décimo es la décima parte.
                    'decimo' => isset($premio['dinero']) ? intdiv($premio['dinero'], 10) : null,
                ];
            }

            foreach ($terminaciones as $n => &$fila) {
                if (substr($premio['numero'], -$n) !== $fila['terminacion']) {
                    continue;
                }
                $fila['total']++;
                if ($premio['premio'] === self::GORDO) {
                    $fila['gordo']++;
                    $fila['gordo_ultimo'] = max((int) $fila['gordo_ultimo'], (int) $premio['anio']);
                }
            }
            unset($fila);
        }

        usort($apariciones, fn ($a, $b) => $b['anio'] <=> $a['anio']);

        return [
            'numero' => $numero,
            'apariciones' => $apariciones,
            'terminaciones' => array_values($terminaciones),
            'desde' => $anios ? min($anios) : null,
            'hasta' => $anios ? max($anios) : null,
        ];
    }
}
