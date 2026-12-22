@extends('layouts.index')

@section('post', 'true')
@section('titulo', $post->titulo. " | Jon de Casa")
@section('keywords', $post->metaSeo)
@section('resumen', $post->resumen)
@if($post->header && $post->header->ruta)
    @section('header', asset("img/posts/".$post->header->ruta) )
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
                @if($post->header)
                    <img class="cabecera-post" src="{{ asset('img/posts/'.$post->header->ruta) }}" alt="{{ $post->header->altText }}" onerror="this.remove()">
                @endif

                <div class="prosa">{!! $post->contenido !!}</div>

                @if($post->componente === 'loteria-navidad')
                    @include('componentes.posts.loteria-navidad')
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
@endsection
