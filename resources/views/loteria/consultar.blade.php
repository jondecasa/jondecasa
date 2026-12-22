@extends('layouts.index')

@section('cuerpo')
@include('layouts.navFixed')
<div class="container py-5">
    <div class="pt-5"></div>
    <h1>Consulta tu número de la Lotería de Navidad</h1>

    @include('loteria._formulario')

    @if($resultado !== null)
        <hr>
        <h2 class="h4">Número {{ $resultado['numero'] }}</h2>
        @if($resultado['desde'])
            <p class="text-muted">Histórico de {{ $resultado['desde'] }} a {{ $resultado['hasta'] }}.</p>
        @endif

        @if(count($resultado['apariciones']))
            <p>Ha salido premiado <strong>{{ count($resultado['apariciones']) }}</strong> {{ count($resultado['apariciones']) === 1 ? 'vez' : 'veces' }}.</p>
            <table class="table">
                <thead><tr><th>Año</th><th>Premio</th><th>Al décimo</th></tr></thead>
                <tbody>
                    @foreach($resultado['apariciones'] as $fila)
                        <tr>
                            <td>{{ $fila['anio'] }}</td>
                            <td>{{ $fila['premio'] }}</td>
                            <td>{{ $fila['decimo'] === null ? '—' : number_format($fila['decimo'], 0, ',', '.').' €' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p>Este número no aparece premiado en el histórico.</p>
        @endif

        <h3 class="h5">Terminaciones</h3>
        <table class="table">
            <thead><tr><th>Acaba en</th><th>Veces en el Gordo</th><th>Último Gordo</th><th>Veces en cualquier premio</th></tr></thead>
            <tbody>
                @foreach($resultado['terminaciones'] as $fila)
                    <tr>
                        <td class="text-monospace">{{ $fila['terminacion'] }}</td>
                        <td>{{ $fila['gordo'] }}</td>
                        <td>{{ $fila['gordo_ultimo'] ?? '—' }}</td>
                        <td>{{ $fila['total'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="text-muted">Todos los números tienen la misma probabilidad en cada sorteo.</p>
    @endif
</div>
@endsection
