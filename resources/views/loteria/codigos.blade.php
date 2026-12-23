<x-app-layout>
<div class="container-xl mt-2 py-2">
    <div class="table-wrapper">
        <div class="table-title">
            <div class="row">
                <div class="col-12"><h2><b>Códigos de lotería</b></h2></div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="tablaRegistros">
                <thead><tr><th>Código</th><th>Comprador</th><th>Número consultado</th><th>Consultado el</th><th>Comprado el</th><th>Pedido</th></tr></thead>
                <tbody>
                    @foreach($codigos as $codigo)
                    @php $pedido = $codigo->pedido; @endphp
                    <tr>
                        <td><code>{{ $codigo->codigo }}</code></td>
                        <td>{{ $pedido->email ?? '—' }}</td>
                        <td>
                            @if($codigo->numero_consultado !== null)
                                <b>{{ $codigo->numero_consultado }}</b>
                            @else
                                <span class="text-muted">Sin usar</span>
                            @endif
                        </td>
                        <td data-order="{{ optional($codigo->consultado_at)->timestamp ?? 0 }}">
                            {{ optional($codigo->consultado_at)->timezone('Europe/Madrid')?->format('d/m/Y H:i') ?? '—' }}
                        </td>
                        <td data-order="{{ optional($pedido->pagado_at)->timestamp ?? 0 }}">
                            {{ optional($pedido->pagado_at)->timezone('Europe/Madrid')?->format('d/m/Y H:i') ?? '—' }}
                        </td>
                        <td data-order="{{ $pedido->id }}">
                            #{{ $pedido->id }}
                            @if(\Illuminate\Support\Str::startsWith($pedido->stripe_session_id, 'prueba_'))
                                <span class="badge badge-secondary">Prueba</span>
                            @else
                                {{ number_format($pedido->importe_centimos / 100, 2, ',', '.') }} €
                            @endif
                            @if($pedido->estado === 'reembolsado')
                                <span class="badge badge-danger">Reembolsado</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
$(document).ready(function() {
    // order vacío: se respeta el orden del servidor, lo último primero.
    $('#tablaRegistros').DataTable({ "order": [], "language": @php echo file_get_contents(public_path('lang/spanish.json')) @endphp });
});
</script>
</x-app-layout>
