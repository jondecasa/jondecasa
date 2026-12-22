@extends('layouts.index')

@section('titulo', 'Página no encontrada')

@section('cuerpo')

@include('layouts.navFixed')

<main id="contenido" class="articulo">
    <h1 class="titulo-pagina">Aquí no hay nada</h1>
    <p>La página que buscas no existe o ha cambiado de sitio.</p>
    <p class="acciones">
        <a class="button" href="{{ url('/') }}">Ir al inicio</a>
        <a class="button button-linea" href="{{ url('/blog') }}">Ver el blog</a>
    </p>
</main>
@endsection
