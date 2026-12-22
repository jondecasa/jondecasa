<?php

namespace App\Services\Loteria;

/** Todo lo que se sabe de un número y sus terminaciones según el histórico. */
class EstadisticasNumero
{
    public const GORDO = 'Gordo';

    public const PRINCIPALES = [self::GORDO, '2.º premio', '3.er premio', '4.º premio', '5.º premio'];

    /** Lo que cuesta un décimo de Navidad desde 2002, en euros. */
    public const PRECIO_DECIMO = 20;

    public static function calcular(string $numero, iterable $premios): array
    {
        $apariciones = [];
        $terminaciones = [];
        $gordos = [];          // año => número del Gordo
        $premiadosAnio = [];   // año => cuántos números tuvieron premio
        $mayorAnio = [];       // año => número premiado más alto
        $vecesPorNumero = [];

        // Terminaciones de 1 a 4 cifras; las 5 son el número completo.
        for ($n = 1; $n < strlen($numero); $n++) {
            $terminaciones[$n] = [
                'terminacion' => substr($numero, -$n),
                'gordo' => 0,
                'gordo_ultimo' => null,
                'gordo_anios' => [],
                'total' => 0,
            ];
        }

        foreach ($premios as $premio) {
            $anio = (int) $premio['anio'];
            $premiadosAnio[$anio] = ($premiadosAnio[$anio] ?? 0) + 1;
            $mayorAnio[$anio] = max($mayorAnio[$anio] ?? 0, (int) $premio['numero']);
            $vecesPorNumero[$premio['numero']] = ($vecesPorNumero[$premio['numero']] ?? 0) + 1;

            if ($premio['premio'] === self::GORDO) {
                $gordos[$anio] = $premio['numero'];
            }

            if ($premio['numero'] === $numero) {
                $apariciones[] = [
                    'anio' => $anio,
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
                    $fila['gordo_ultimo'] = max((int) $fila['gordo_ultimo'], $anio);
                    $fila['gordo_anios'][] = $anio;
                }
            }
            unset($fila);
        }

        usort($apariciones, fn ($a, $b) => $b['anio'] <=> $a['anio']);
        ksort($premiadosAnio);

        $sorteos = self::sorteos($numero, $apariciones, $gordos, array_keys($premiadosAnio), $mayorAnio);
        $jugados = array_filter($sorteos, fn ($s) => $s['tipo'] !== 'fuera');
        $reintegros = count(array_filter($sorteos, fn ($s) => $s['reintegro']));

        // Veces que le "tocaría" salir a un número cualquiera en los sorteos en que estaba este.
        $media = 0;
        foreach ($jugados as $sorteo) {
            $media += $premiadosAnio[$sorteo['anio']] / self::bombo($mayorAnio[$sorteo['anio']]);
        }

        $veces = count($apariciones);
        $universo = 10 ** strlen($numero);
        $conMasOIgual = count(array_filter($vecesPorNumero, fn ($v) => $v >= $veces));

        $cifraGordo = array_fill(0, 10, 0);
        foreach ($gordos as $gordo) {
            $cifraGordo[(int) substr($gordo, -1)]++;
        }

        foreach ($terminaciones as $n => &$fila) {
            rsort($fila['gordo_anios']);
            $fila['esperado'] = count($gordos) / 10 ** $n;
        }
        unset($fila);

        return [
            'numero' => $numero,
            'apariciones' => $apariciones,
            'terminaciones' => array_values($terminaciones),
            'desde' => $premiadosAnio ? array_key_first($premiadosAnio) : null,
            'hasta' => $premiadosAnio ? array_key_last($premiadosAnio) : null,
            'sorteos' => $sorteos,
            'jugados' => count($jugados),
            'principales' => count(array_filter($apariciones, fn ($a) => in_array($a['premio'], self::PRINCIPALES, true))),
            'reintegros' => $reintegros,
            'media' => $media,
            // Porcentaje de todos los números que han salido menos veces que este.
            'mejor_que' => $veces === 0 ? 0 : (int) floor(($universo - $conMasOIgual) * 100 / $universo),
            'sin_premio' => (int) round(($universo - count($vecesPorNumero)) * 100 / $universo),
            'maximo' => $vecesPorNumero ? max($vecesPorNumero) : 0,
            'gastado' => count($jugados) * self::PRECIO_DECIMO,
            'ganado' => array_sum(array_column($sorteos, 'decimo')) + $reintegros * self::PRECIO_DECIMO,
            'cifra_gordo' => $cifraGordo,
        ];
    }

    /** Qué le pasó al número en cada sorteo, del más antiguo al más reciente. */
    private static function sorteos(string $numero, array $apariciones, array $gordos, array $anios, array $mayorAnio): array
    {
        $porAnio = array_column($apariciones, null, 'anio');

        return array_map(function ($anio) use ($numero, $porAnio, $gordos, $mayorAnio) {
            $premio = $porAnio[$anio] ?? null;
            $gordo = $gordos[$anio] ?? null;

            // Reintegro: misma última cifra que el Gordo (el propio Gordo no lo cobra).
            $reintegro = $gordo !== null && $gordo !== $numero && substr($gordo, -1) === substr($numero, -1);

            // No todos los años ha habido 100.000 números en el bombo.
            $jugaba = $premio !== null || (int) $numero < self::bombo($mayorAnio[$anio]);
            $reintegro = $reintegro && $jugaba;

            $tipo = match (true) {
                $premio !== null && in_array($premio['premio'], self::PRINCIPALES, true) => 'principal',
                $premio !== null => 'premio',
                $reintegro => 'reintegro',
                $jugaba => 'nada',
                default => 'fuera',
            };

            return [
                'anio' => $anio,
                'tipo' => $tipo,
                'premio' => $premio['premio'] ?? null,
                'decimo' => (int) ($premio['decimo'] ?? 0),
                'reintegro' => $reintegro,
                'gordo' => $gordo,
            ];
        }, $anios);
    }

    /** Números que había en el bombo, deducidos del premiado más alto (66.000, 85.000 o 100.000). */
    private static function bombo(int $mayorPremiado): int
    {
        return (intdiv($mayorPremiado, 1000) + 1) * 1000;
    }
}
