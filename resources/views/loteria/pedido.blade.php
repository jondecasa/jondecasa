@extends('layouts.index')

@section('cuerpo')
@include('layouts.navFixed')
<div class="container py-5">
    <div class="pt-5"></div>
    @if($pedido->pagado())
        <h1>Tus códigos</h1>
        <p>Guárdalos o guarda esta página.@if($pedido->email) También los enviamos a {{ $pedido->email }}.@endif</p>
        <ul class="list-group mb-3">
            @foreach($pedido->codigos as $codigo)
                <li class="list-group-item text-monospace h5 mb-0">
                    {{ $codigo->codigo }}
                    @if($codigo->numero_consultado)
                        <small class="text-muted">— usado para el {{ $codigo->numero_consultado }}</small>
                    @endif
                </li>
            @endforeach
        </ul>
        <a href="{{ route('loteria.consultar') }}" class="btn button button-alt">Consultar un número</a>
    @elseif($pedido->estado === 'pendiente')
        <h1>Confirmando el pago…</h1>
        <p>Todavía no nos consta el pago. Recarga la página en unos segundos.</p>
    @else
        <h1>Pedido {{ $pedido->estado }}</h1>
        <p>Este pedido no tiene códigos activos.</p>
    @endif
</div>
@endsection
