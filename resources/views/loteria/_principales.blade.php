@php
    $sorteo = \App\Services\Loteria\Gordos::ultimoSorteo(app(\App\Services\Loteria\HistoricoLoteria::class));
@endphp

@if($sorteo)
<section class="sorteo" aria-labelledby="sorteo-titulo">
    <h2 id="sorteo-titulo">Lotería de Navidad {{ $sorteo['anio'] }}: premios principales</h2>

    <dl>
        @foreach($sorteo['premios'] as $nombre => $premio)
            <div @class(['gordo' => $nombre === \App\Services\Loteria\EstadisticasNumero::GORDO, 'pareja' => count($premio['numeros']) === 2, 'varios' => count($premio['numeros']) > 2])>
                <dt>
                    {{ $nombre === \App\Services\Loteria\EstadisticasNumero::GORDO ? 'El Gordo' : (count($premio['numeros']) > 1 ? str_replace('premio', 'premios', $nombre) : $nombre) }}
                    @if($premio['decimo'])
                        <small>{{ number_format($premio['decimo'], 0, ',', '.') }} € al décimo</small>
                    @endif
                </dt>
                @foreach($premio['numeros'] as $numero)
                    <dd>{{ $numero }}</dd>
                @endforeach
            </div>
        @endforeach
    </dl>

    @isset($sorteo['premios'][\App\Services\Loteria\EstadisticasNumero::GORDO])
        <p>Los números acabados en <strong>{{ substr($sorteo['premios'][\App\Services\Loteria\EstadisticasNumero::GORDO]['numeros'][0], -1) }}</strong> tienen reintegro. Antes de cobrar o romper un décimo, compruébalo en la lista oficial de Loterías.</p>
    @endisset
</section>
@endif
