@extends('layouts.index')

@section('titulo', 'Consulta tu número')
@section('sin_indexar', 'true')

@section('cuerpo')
@include('layouts.navFixed')
<link rel="stylesheet" href="{{ asset('css/loteria.css') }}">
<main id="contenido" class="container pb-5 lot-pagina">
    @if($resultado === null)
        <h1>Consulta tu número de la Lotería de Navidad</h1>
        @include('loteria._formulario')
    @else
        @include('loteria._resultado')
        <hr>
        <h2 class="h5">¿Otro número?</h2>
        <p class="text-muted">Necesitas un código sin usar. Este resultado puedes volver a verlo desde la página de tu pedido.</p>
        @include('loteria._formulario', ['vacio' => true])
    @endif
</main>
@endsection
