<?php

namespace App\Services\Loteria;

/**
 * Histórico de premios de la Lotería de Navidad. Cuando estén las tablas, crear una
 * implementación y enlazarla en AppServiceProvider en lugar de HistoricoPendiente.
 */
interface HistoricoLoteria
{
    public function disponible(): bool;

    /**
     * Todos los premios del histórico, uno por número premiado y año.
     * El primer premio se llama EstadisticasNumero::GORDO y el número va con sus
     * cinco cifras (con ceros a la izquierda).
     *
     * @return iterable<array{anio: int, premio: string, numero: string}>
     */
    public function premios(): iterable;
}
