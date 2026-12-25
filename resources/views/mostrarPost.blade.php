@extends('layouts.index')

@php
    $periodo = $post->componente === 'loteria-navidad' ? app(\App\Services\Loteria\HistoricoLoteria::class)->periodo() : null;
    // La calculadora lleva título y descripción pensados para las búsquedas.
    $tituloSeo = $periodo ? $post->titulo.' Histórico '.$periodo[0].'-'.$periodo[1] : $post->titulo.' | Jon de Casa';
    $descripcion = $periodo
        ? '¿Cuántas veces ha salido tu número en la Lotería de Navidad? Premios de '.$periodo[0].' a '.$periodo[1].', pedrea y terminaciones, y todos los Gordos año a año.'
        : $post->resumen;

    $imagen = $post->header && $post->header->ruta ? asset('img/posts/'.$post->header->ruta) : null;
    $fichero = $imagen ? public_path('img/posts/'.$post->header->ruta) : null;
    $medidas = $fichero && is_file($fichero) ? getimagesize($fichero) : null;
    $textoImagen = $post->header?->altText ?: $post->titulo;

    $raiz = rtrim(config('app.url'), '/');
    $datos = [
        '@context' => 'https://schema.org',
        '@graph' => [
            array_filter([
                '@type' => 'BlogPosting',
                'headline' => $post->titulo,
                'description' => $descripcion,
                'image' => $imagen,
                'datePublished' => $post->metaPublicado,
                'dateModified' => $post->metaModificado,
                'inLanguage' => 'es',
                'mainEntityOfPage' => $raiz.request()->getPathInfo(),
                'author' => ['@type' => 'Person', 'name' => 'Jon de Casa', 'url' => $raiz],
            ]),
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => $raiz],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => $raiz.'/blog'],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $post->titulo],
                ],
            ],
        ],
    ];
@endphp

@section('post', 'true')
@section('titulo', $tituloSeo)
@section('keywords', $post->metaSeo)
@section('resumen', $descripcion)
@if($imagen)
    @section('header', $imagen)
@endif
@if($medidas)
    @section('ancho_imagen', $medidas[0])
    @section('alto_imagen', $medidas[1])
@endif
@section('publicado', $post->metaPublicado)
@section('actualizado', $post->metaModificado)

@section('cuerpo')

@include('layouts.navFixed')

<main id="contenido" class="ancho pagina">
    <header class="titular">
        <h1 class="titulo-pagina">{{ $post->titulo }}</h1>
        @if($post->fechaPublicacion)
            <time datetime="{{ date('Y-m-d', strtotime($post->fechaPublicacion)) }}">{{ date('d/m/Y', strtotime($post->fechaPublicacion)) }}</time>
        @endif
    </header>

    <div class="columnas">
        <div>
            <article>
                @if($post->componente === 'loteria-navidad')
                    @include('loteria._principales')
                @endif

                {{-- En la calculadora la imagen no se ve, solo se usa al compartir: empujaba el contenido abajo. --}}
                @if($post->header && $post->componente !== 'loteria-navidad')
                    <img class="cabecera-post" src="{{ $imagen }}" alt="{{ $textoImagen }}" @if($medidas) width="{{ $medidas[0] }}" height="{{ $medidas[1] }}" @endif fetchpriority="high" onerror="this.remove()">
                @endif

                <div class="prosa">{!! $post->contenido !!}</div>

                @if($post->componente === 'loteria-navidad')
                    @include('componentes.posts.loteria-navidad')
                    @include('loteria._guia')
                @endif
            </article>

            @if($postAnterior || $postPosterior)
                <nav class="otros-posts" aria-label="Entrada anterior y siguiente">
                    @if($postAnterior)
                        <a href="{{ url('blog/'.$postAnterior->slug) }}"><small>Anterior</small>{{ $postAnterior->titulo }}</a>
                    @endif
                    @if($postPosterior)
                        <a class="siguiente" href="{{ url('blog/'.$postPosterior->slug) }}"><small>Siguiente</small>{{ $postPosterior->titulo }}</a>
                    @endif
                </nav>
            @endif

            <p class="volver"><a class="button button-linea button-medium" href="{{ url('/blog') }}">Volver al blog</a></p>
        </div>

        @if($recientes->isNotEmpty())
            <aside class="lateral">
                <h2>Más entradas</h2>
                <ul>
                    @foreach($recientes as $reciente)
                        <li>
                            <a href="{{ url('blog/'.$reciente->slug) }}">
                                <span class="mini">
                                    @if($reciente->header)
                                        <img src="{{ asset('img/posts/'.$reciente->header->ruta) }}" alt="" loading="lazy" onerror="this.remove()">
                                    @endif
                                </span>
                                <span>{{ $reciente->titulo }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </aside>
        @endif
    </div>
</main>
<script type="application/ld+json">{!! json_encode($datos, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endsection
