@php
    $gordos = \App\Services\Loteria\Gordos::porAnio(app(\App\Services\Loteria\HistoricoLoteria::class));
    $cifras = array_fill(0, 10, 0);
    foreach ($gordos as $numero) {
        $cifras[(int) substr($numero, -1)]++;
    }
    $maximo = max($cifras);
    $favoritas = array_keys($cifras, $maximo);
    $nunca = array_keys($cifras, 0);

    // Las respuestas se ven en la página y se repiten en los datos estructurados.
    $preguntas = [
        '¿Cuánto se cobra por un décimo del Gordo de Navidad?' => 'El Gordo paga 400.000 € al décimo. Los primeros 40.000 € están exentos de impuestos y el resto tributa al 20 %, así que se cobran 328.000 €.',
        '¿Qué probabilidad hay de que me toque el Gordo?' => 'Con un décimo, una entre 100.000. Es la misma para cualquier número.',
        '¿Un número que ya ha salido tiene más o menos probabilidad de repetir?' => 'No. Cada sorteo empieza de cero y lo que pasó otros años no cambia lo que puede pasar.',
        '¿Qué es el reintegro?' => 'Si tu número acaba en la misma cifra que el Gordo, recuperas los 20 € que cuesta el décimo.',
        '¿Cuánto se cobra con la pedrea?' => 'La pedrea paga 100 € al décimo.',
        '¿Cuándo se celebra el sorteo de Navidad?' => 'Cada 22 de diciembre, en Madrid.',
    ];
@endphp

@if($gordos)
<section class="consulta guia my-5">
    <h2>Números del Gordo de Navidad de {{ min(array_keys($gordos)) }} a {{ max(array_keys($gordos)) }}</h2>
    <table class="table table-sm">
        <thead><tr><th scope="col">Año</th><th scope="col">Número del Gordo</th><th scope="col">Termina en</th></tr></thead>
        <tbody>
            @foreach($gordos as $anio => $numero)
                <tr><td>{{ $anio }}</td><td><strong>{{ $numero }}</strong></td><td>{{ substr($numero, -1) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>¿En qué número acaba más veces el Gordo?</h2>
    <p>
        En {{ count($gordos) }} sorteos, el Gordo ha acabado más veces en <strong>{{ implode(' y ', $favoritas) }}</strong>: {{ $maximo }} {{ $maximo === 1 ? 'vez' : 'veces' }}.
        @if($nunca)
            Nunca ha acabado en {{ implode(' ni en ', $nunca) }} en este periodo.
        @endif
        No significa que este año sea más probable.
    </p>
    <table class="table table-sm text-center">
        <thead><tr><th scope="row" class="text-left">Terminación</th>@foreach($cifras as $cifra => $veces)<th scope="col">{{ $cifra }}</th>@endforeach</tr></thead>
        <tbody><tr><th scope="row" class="text-left">Veces</th>@foreach($cifras as $veces)<td>{{ $veces }}</td>@endforeach</tr></tbody>
    </table>

    <h2>Preguntas frecuentes</h2>
    @foreach($preguntas as $pregunta => $respuesta)
        <h3>{{ $pregunta }}</h3>
        <p>{{ $respuesta }}</p>
    @endforeach
</section>

<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => collect($preguntas)->map(fn ($respuesta, $pregunta) => [
        '@type' => 'Question',
        'name' => $pregunta,
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $respuesta],
    ])->values()->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endif
