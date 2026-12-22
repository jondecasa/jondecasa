@extends('layouts.index')

@section('titulo', 'Tus códigos')

@section('cuerpo')
@include('layouts.navFixed')
<link rel="stylesheet" href="{{ asset('css/loteria.css') }}">
<main id="contenido" class="container pb-5 lot-pagina">
    @if($pedido->pagado())
        <h1>Tus códigos</h1>
        <p>Guárdalos o guarda esta página.@if($pedido->email) También los enviamos a {{ $pedido->email }}.@endif</p>
        <ul class="list-group mb-3">
            @foreach($pedido->codigos as $codigo)
                <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center">
                    <span class="text-monospace h5 mb-0">{{ $codigo->codigo }}</span>
                    <form method="POST" action="{{ route('loteria.consultar.enviar') }}" class="form-inline">
                        @csrf
                        <input type="hidden" name="codigo" value="{{ $codigo->codigo }}">
                        @if($codigo->numero_consultado)
                            <input type="hidden" name="numero" value="{{ $codigo->numero_consultado }}">
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Ver el {{ $codigo->numero_consultado }}</button>
                        @else
                            <input type="text" name="numero" class="form-control form-control-sm mr-2" inputmode="numeric" pattern="[0-9]+" minlength="{{ config('loteria.cifras') }}" maxlength="{{ config('loteria.cifras') }}" placeholder="Número" aria-label="Número a consultar" required>
                            <button type="submit" class="btn btn-sm button button-alt button-medium">Consultar</button>
                        @endif
                    </form>
                </li>
            @endforeach
        </ul>
        <p class="text-muted">Escribe un número junto a un código para consultarlo. Cada código se queda asociado a ese número.</p>
    @elseif($pedido->estado === 'pendiente')
        <h1>Confirmando el pago…</h1>
        <p>Todavía no nos consta el pago. Recarga la página en unos segundos.</p>
    @else
        <h1>Pedido {{ $pedido->estado }}</h1>
        <p>Este pedido no tiene códigos activos.</p>
    @endif
</main>
@endsection
