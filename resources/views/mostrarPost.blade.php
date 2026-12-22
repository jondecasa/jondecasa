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

<main id="contenido" class="articulo">
    <article>
        <header>
            <h1>{{ $post->titulo }}</h1>
            @if($post->fechaPublicacion)
                <time datetime="{{ date('Y-m-d', strtotime($post->fechaPublicacion)) }}">{{ date('d/m/Y', strtotime($post->fechaPublicacion)) }}</time>
            @endif
        </header>

        @if($post->header)
            <img class="cabecera-post" src="{{ asset('img/posts/'.$post->header->ruta) }}" alt="{{ $post->header->altText }}" onerror="this.remove()">
        @endif

        <div class="prosa">{!! $post->contenido !!}</div>

        @if($post->componente === 'loteria-navidad')
            @include('componentes.posts.loteria-navidad')
        @endif
    </article>

    @if($postAnterior || $postPosterior)
        <nav class="otros-posts" aria-label="Más entradas">
            @if($postAnterior)
                <a href="{{ url('blog/'.$postAnterior->slug) }}"><small>Anterior</small>{{ $postAnterior->titulo }}</a>
            @endif
            @if($postPosterior)
                <a class="siguiente" href="{{ url('blog/'.$postPosterior->slug) }}"><small>Siguiente</small>{{ $postPosterior->titulo }}</a>
            @endif
        </nav>
    @endif

    <p class="volver"><a class="button button-linea button-medium" href="{{ url('/blog') }}">Volver al blog</a></p>
</main>
@endsection
