@php
    $r = $resultado;
    $veces = count($r['apariciones']);
    $sorteos = count($r['sorteos']);
    $dec = fn ($n, $d = 0) => number_format($n, $d, ',', '.');
    $balance = $r['ganado'] - $r['gastado'];
    $tope = max($r['gastado'], $r['ganado'], 1);
    $ultimaCifra = (int) substr($r['numero'], -1);
    $maxCifra = max(max($r['cifra_gordo']), 1);
    $ultimoPremio = $r['apariciones'][0]['anio'] ?? null;
@endphp

<div class="lot">
    <header class="lot-cabecera">
        <div class="lot-decimo" aria-hidden="true">{{ $r['numero'] }}</div>
        <div>
            <h2 class="h3 mb-2">
                @if($veces === 0)
                    El {{ $r['numero'] }} todavía no ha tenido premio
                @else
                    El {{ $r['numero'] }} ha tenido premio {{ $veces }} {{ $veces === 1 ? 'vez' : 'veces' }}
                @endif
            </h2>
            @if($r['desde'])
                <p class="mb-1">Histórico de {{ $r['desde'] }} a {{ $r['hasta'] }}.</p>
            @endif
            <p class="mb-0 text-muted">
                @if($veces === 0)
                    No es raro: el {{ $r['sin_premio'] }}&nbsp;% de los números tampoco lo ha tenido nunca.
                @else
                    Lo normal para un número en estos sorteos sería {{ $dec($r['media'], 1) }} veces.
                    Ha salido más que el {{ $r['mejor_que'] }}&nbsp;% de los números.
                @endif
            </p>
        </div>
    </header>

    <div class="lot-cifras">
        <div><strong>{{ $veces }}</strong><span>veces premiado en {{ $r['jugados'] }} sorteos</span></div>
        <div><strong>{{ $r['principales'] }}</strong><span>entre los cinco grandes premios</span></div>
        <div><strong>{{ $veces - $r['principales'] }}</strong><span>con pedrea u otros premios</span></div>
        <div><strong>{{ $r['reintegros'] }}</strong><span>veces con reintegro</span></div>
        <div><strong>{{ $ultimoPremio ?? '—' }}</strong><span>último año con premio</span></div>
    </div>

    <section class="lot-bloque">
        <h3 class="h5">Año a año</h3>
        <p class="text-muted">Lo que habría cobrado un décimo del {{ $r['numero'] }} en cada sorteo.</p>
        <ul class="lot-leyenda">
            <li><i class="lot-principal"></i>Gran premio</li>
            <li><i class="lot-premio"></i>Pedrea u otro premio</li>
            <li><i class="lot-reintegro"></i>Solo reintegro</li>
            <li><i class="lot-nada"></i>Nada</li>
            @if($r['jugados'] < $sorteos)
                <li><i class="lot-fuera"></i>No estaba en el bombo</li>
            @endif
        </ul>
        <ol class="lot-anios">
            @foreach($r['sorteos'] as $s)
                @php
                    $cobrado = $s['decimo'] + ($s['reintegro'] ? \App\Services\Loteria\EstadisticasNumero::PRECIO_DECIMO : 0);
                    $detalle = $s['tipo'] === 'fuera'
                        ? 'El número no entraba en el bombo'
                        : ($s['premio'] ?? ($s['reintegro'] ? 'Reintegro' : 'Sin premio'));
                @endphp
                <li class="lot-{{ $s['tipo'] }}" title="{{ $s['anio'] }}: {{ $detalle }}. Gordo: {{ $s['gordo'] ?? '—' }}">
                    <span>{{ $s['anio'] }}</span>
                    <b>{{ $s['tipo'] === 'fuera' ? '·' : ($cobrado ? $dec($cobrado).' €' : '—') }}</b>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="lot-bloque">
        <h3 class="h5">¿Y si lo hubieras jugado todos los años?</h3>
        <p class="text-muted">Un décimo de {{ \App\Services\Loteria\EstadisticasNumero::PRECIO_DECIMO }} € en cada uno de los {{ $r['jugados'] }} sorteos, reintegros incluidos. Importes antes de impuestos.</p>
        <div class="lot-barra">
            <span>Gastado</span>
            <div><i class="lot-gris" style="width: {{ round($r['gastado'] * 100 / $tope, 2) }}%"></i></div>
            <b>{{ $dec($r['gastado']) }} €</b>
        </div>
        <div class="lot-barra">
            <span>Recuperado</span>
            <div><i class="lot-principal" style="width: {{ round($r['ganado'] * 100 / $tope, 2) }}%"></i></div>
            <b>{{ $dec($r['ganado']) }} €</b>
        </div>
        <p class="lot-balance">
            @if($balance > 0)
                Habrías <strong>ganado {{ $dec($balance) }} €</strong>.
            @elseif($balance < 0)
                Habrías <strong>perdido {{ $dec(-$balance) }} €</strong>.
            @else
                Te habrías quedado igual.
            @endif
        </p>
    </section>

    <section class="lot-bloque">
        <h3 class="h5">En qué cifra acaba el Gordo</h3>
        <p class="text-muted">Tu número acaba en <strong>{{ $ultimaCifra }}</strong>: el Gordo ha terminado así {{ $r['cifra_gordo'][$ultimaCifra] }} {{ $r['cifra_gordo'][$ultimaCifra] === 1 ? 'vez' : 'veces' }}.</p>
        <ol class="lot-columnas">
            @foreach($r['cifra_gordo'] as $cifra => $total)
                <li class="{{ $cifra === $ultimaCifra ? 'lot-mia' : '' }}" title="Acabado en {{ $cifra }}: {{ $total }}">
                    <div><b>{{ $total }}</b><i style="height: {{ round($total * 100 / $maxCifra, 2) }}%"></i></div>
                    <span>{{ $cifra }}</span>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="lot-bloque">
        <h3 class="h5">Tus terminaciones</h3>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Acaba en</th><th>Veces en el Gordo</th><th>Lo esperable</th><th>Años</th><th>Números premiados así</th></tr></thead>
                <tbody>
                    @foreach($r['terminaciones'] as $fila)
                        <tr>
                            <td class="text-monospace font-weight-bold">{{ $fila['terminacion'] }}</td>
                            <td>{{ $fila['gordo'] }}</td>
                            <td>{{ $dec($fila['esperado'], $fila['esperado'] < 0.1 ? 3 : 1) }}</td>
                            <td>{{ $fila['gordo_anios'] ? implode(', ', $fila['gordo_anios']) : '—' }}</td>
                            <td>{{ $dec($fila['total']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if($veces)
        <section class="lot-bloque">
            <h3 class="h5">Sus premios</h3>
            <table class="table">
                <thead><tr><th>Año</th><th>Premio</th><th>Al décimo</th></tr></thead>
                <tbody>
                    @foreach($r['apariciones'] as $fila)
                        <tr>
                            <td>{{ $fila['anio'] }}</td>
                            <td>{{ $fila['premio'] }}</td>
                            <td>{{ $fila['decimo'] === null ? '—' : $dec($fila['decimo']).' €' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    <p class="text-muted">Todos los números tienen la misma probabilidad en cada sorteo: lo que ya pasó no cambia lo que pasará.</p>
</div>
