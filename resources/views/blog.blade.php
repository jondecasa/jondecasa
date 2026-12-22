@extends('layouts.index')

@section('titulo', 'Blog')

@section('cuerpo')

@include('layouts.navFixed')

<main id="contenido" class="ancho pagina">
    <h1 class="titulo-pagina">Blog</h1>

    <div class="entradas">
        @forelse($posts as $post)
            <article class="entrada @if($loop->first && $posts->onFirstPage()) entrada-destacada @endif">
                <span class="foto">
                    @if($post->header)
                        {{-- Si falta el fichero, queda el fondo de color. --}}
                        <img src="{{ asset('img/posts/'.$post->header->ruta) }}" alt="{{ $post->header->altText }}" onerror="this.remove()" @unless($loop->first) loading="lazy" @endunless>
                    @endif
                </span>
                <div>
                    <time datetime="{{ date('Y-m-d', strtotime($post->fechaPublicacion)) }}">{{ date('d/m/Y', strtotime($post->fechaPublicacion)) }}</time>
                    <h2><a href="{{ url('blog/'.$post->slug) }}">{{ $post->titulo }}</a></h2>
                    <p>{{ $post->resumen }}</p>
                </div>
            </article>
        @empty
            <p>Todavía no hay nada publicado.</p>
        @endforelse
    </div>

    @if ($posts->hasPages())
        <div class="paginacion">{{ $posts->links('pagination::bootstrap-4') }}</div>
    @endif
</main>
@endsection
