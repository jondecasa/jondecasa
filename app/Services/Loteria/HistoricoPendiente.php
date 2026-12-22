<?php

namespace App\Services\Loteria;

class HistoricoPendiente implements HistoricoLoteria
{
    public function disponible(): bool
    {
        return false;
    }

    public function premios(): iterable
    {
        return [];
    }
}
