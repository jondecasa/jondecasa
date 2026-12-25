<?php

namespace App\Services;

use App\Models\Facturas;
use Barryvdh\DomPDF\Facade\Pdf;

class FacturaPdf
{
    /** PDF ya maquetado, listo para descargar. */
    public static function generar(Facturas $factura): \Barryvdh\DomPDF\PDF
    {
        $pdf = Pdf::loadView('facturas.exportar', compact('factura'));
        $pdf->render();

        // La numeración se pinta al final, cuando ya se sabe cuántas páginas hay.
        $dompdf = $pdf->getDomPDF();
        $dompdf->getCanvas()->page_text(496, 801, 'Página {PAGE_NUM} de {PAGE_COUNT}',
            $dompdf->getFontMetrics()->getFont('Helvetica'), 8, [0.42, 0.40, 0.45]);

        return $pdf;
    }
}
