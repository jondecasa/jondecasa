<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title>Factura {{ $factura->numFactura }}</title>
        @php
            // Dompdf solo entiende CSS 2.1: la maquetación va con tablas, sin Bootstrap.
            $ticker = $factura->moneda?->ticker ?: 'EUR';
            $simbolo = $ticker === 'EUR' ? '€' : $ticker;
            $dinero = fn ($valor) => number_format((float) $valor, 2, ',', '.')."\u{00A0}".$simbolo;
            // Cantidades y porcentajes sin ceros de relleno: 1, 12,5, 21.
            $numero = fn ($valor) => rtrim(rtrim(number_format((float) $valor, 2, ',', '.'), '0'), ',');
            $fecha = fn ($valor) => date('d/m/Y', strtotime($valor));
            $cuotaIva = round($factura->base * $factura->iva / 100, 2);
            $cuotaRetencion = round($factura->base * $factura->retencion / 100, 2);
        @endphp
        <style>
            @page { margin: 18mm 16mm 26mm; }
            body { margin: 0; font-family: Helvetica, sans-serif; font-size: 9.5pt; line-height: 1.35; color: #1d1b20; }
            table { width: 100%; border-collapse: collapse; }
            td, th { padding: 0; vertical-align: top; text-align: left; }
            .derecha { text-align: right; }
            .gris { color: #6b6772; }

            .emisor strong { font-size: 13pt; }
            .logo { width: 48px; }
            .titulo { font-size: 24pt; font-weight: bold; color: #800080; line-height: 1; }
            .numero { font-size: 11pt; margin-top: 6px; }

            .separador { margin-top: 22px; border-top: 2px solid #800080; }
            .partes > tbody > tr > td { padding-top: 14px; }
            .partes h2 { margin: 0 0 4px; font-size: 9pt; font-weight: normal; color: #6b6772; }
            .cliente { font-size: 11pt; font-weight: bold; }
            .fechas td { padding: 0 0 3px; }

            .lineas { margin-top: 26px; }
            .lineas th { padding: 0 8px 6px; border-bottom: 1px solid #1d1b20; font-size: 9pt; }
            .lineas td { padding: 8px; border-bottom: 1px solid #e4e1e8; }
            .lineas tr { page-break-inside: avoid; }
            .lineas th.derecha { text-align: right; }

            /* Totales y observaciones no se parten entre dos páginas. */
            .cierre { page-break-inside: avoid; }
            .totales { width: 46%; margin: 14px 0 0 54%; }
            .totales td { padding: 4px 8px; }
            .totales .total td { padding: 9px 8px; background: #800080; color: #fff; font-size: 13pt; font-weight: bold; }

            .observaciones { margin-top: 28px; padding: 12px 14px; background: #f6f3f8; }
            .observaciones h2 { margin: 0 0 4px; font-size: 9pt; font-weight: normal; color: #6b6772; }

            .pie { position: fixed; left: 0; right: 0; bottom: -15mm; border-top: 1px solid #e4e1e8; padding-top: 7px; font-size: 8pt; color: #6b6772; }
            .pie span { margin-right: 16px; }
        </style>
    </head>
    <body>
        <div class="pie">
            <span>https://jondecasa.com</span>
            <span>contacto@jondecasa.com</span>
            <span>Tel. 676123223</span>
        </div>

        <table>
            <tr>
                <td style="width: 62px;">
                    <img class="logo" src="{{ public_path('img/logo.png') }}" alt="">
                </td>
                <td class="emisor">
                    <strong>Jon Ander de Casa Lombilla</strong><br>
                    Calle Severo Ochoa 8, D 2-2<br>
                    28232 Las Rozas, Madrid<br>
                    NIF: 0258968T
                </td>
                <td class="derecha" style="width: 40%;">
                    <div class="titulo">Factura</div>
                    <div class="numero">Nº {{ $factura->numFactura }}</div>
                </td>
            </tr>
        </table>

        <div class="separador"></div>

        <table class="partes">
            <tr>
                <td style="width: 58%; padding-right: 20px;">
                    <h2>Facturar a</h2>
                    <div class="cliente">{{ $factura->cliente->nombre }}</div>
                    <div>{{ $factura->cliente->direccion }}</div>
                    @if($factura->cliente->dni)
                        <div>NIF: {{ $factura->cliente->dni }}</div>
                    @endif
                </td>
                <td>
                    <table class="fechas">
                        <tr><td class="gris">Fecha</td><td class="derecha">{{ $fecha($factura->fecha) }}</td></tr>
                        @if($factura->vencimiento)
                            <tr><td class="gris">Vencimiento</td><td class="derecha">{{ $fecha($factura->vencimiento) }}</td></tr>
                        @endif
                        @if($factura->formaPago)
                            <tr><td class="gris">Forma de pago</td><td class="derecha">{{ $factura->formaPago->pago }}</td></tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>

        <table class="lineas">
            <thead>
                <tr>
                    <th style="width: 52%;">Concepto</th>
                    <th class="derecha" style="width: 12%;">Cantidad</th>
                    <th class="derecha" style="width: 18%;">Precio</th>
                    <th class="derecha" style="width: 18%;">Importe</th>
                </tr>
            </thead>
            <tbody>
                @foreach($factura->detalle as $detalle)
                    <tr>
                        <td>{{ $detalle->concepto }}</td>
                        <td class="derecha">{{ $numero($detalle->cantidad) }}</td>
                        <td class="derecha">{{ $dinero($detalle->importe) }}</td>
                        <td class="derecha">{{ $dinero($detalle->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="cierre">
            <table class="totales">
                <tr><td>Base imponible</td><td class="derecha">{{ $dinero($factura->base) }}</td></tr>
                <tr><td>IVA ({{ $numero($factura->iva) }} %)</td><td class="derecha">{{ $dinero($cuotaIva) }}</td></tr>
                @if((float) $factura->retencion)
                    <tr><td>Retención IRPF ({{ $numero($factura->retencion) }} %)</td><td class="derecha">-{{ $dinero($cuotaRetencion) }}</td></tr>
                @endif
                <tr class="total"><td>Total</td><td class="derecha">{{ $dinero($factura->total) }}</td></tr>
                @if($ticker !== 'EUR' && (float) $factura->totalEur)
                    <tr><td class="gris">Equivalente en euros</td><td class="derecha gris">{{ number_format((float) $factura->totalEur, 2, ',', '.') }}&nbsp;€</td></tr>
                @endif
            </table>

            @if(trim((string) $factura->observaciones) !== '')
                <div class="observaciones">
                    <h2>Observaciones</h2>
                    {!! nl2br(e(trim($factura->observaciones))) !!}
                </div>
            @endif
        </div>
    </body>
</html>
