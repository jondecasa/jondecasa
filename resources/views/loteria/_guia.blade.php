@php
    // Las respuestas se ven en la página y se repiten en los datos estructurados.
    $preguntas = [
        '¿Cuánto se cobra por un décimo del Gordo de Navidad?' => 'El Gordo paga 400.000 € al décimo. Los primeros 40.000 € están exentos de impuestos y el resto tributa al 20 %, así que se cobran 328.000 €.',
        '¿Qué probabilidad hay de que me toque el Gordo?' => 'Con un décimo, una entre 100.000. Es la misma para cualquier número.',
        '¿Qué es el reintegro?' => 'Si tu número acaba en la misma cifra que el Gordo, recuperas los 20 € que cuesta el décimo.',
        '¿Cuánto se cobra con la pedrea?' => 'La pedrea paga 100 € al décimo.',
        '¿Cuándo se celebra el sorteo de Navidad?' => 'Cada 22 de diciembre, en Madrid.',
    ];
@endphp

<section class="consulta guia my-5">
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
