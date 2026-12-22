<section class="my-4">
    <div class="card mb-4">
        <div class="card-body">
            <h2 class="h4">Consulta tu número</h2>
            <p>Cuántas veces ha salido premiado y qué ha pasado con sus terminaciones.</p>
            @include('loteria._formulario')
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h4">¿No tienes código?</h2>
            <p>El pack trae {{ config('loteria.codigos_por_pack') }} códigos para consultar {{ config('loteria.codigos_por_pack') }} números.</p>
            <p class="h5">{{ number_format(config('loteria.precio_centimos') / 100, 2, ',', '.') }} €</p>

            @if($errors->has('compra') || $errors->has('acepto'))
                <div class="alert alert-danger">{{ $errors->first('compra') ?: $errors->first('acepto') }}</div>
            @endif

            @if(\App\Http\Controllers\LoteriaController::ventaDisponible())
                <form method="POST" action="{{ route('loteria.comprar') }}">
                    @csrf
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" id="acepto" name="acepto" value="1" required>
                        <label class="form-check-label" for="acepto">Quiero recibir los códigos al momento y entiendo que por ello pierdo el derecho de desistimiento.</label>
                    </div>
                    <button type="submit" class="btn button button-alt">Comprar {{ config('loteria.codigos_por_pack') }} códigos</button>
                </form>
            @else
                <p class="text-muted">La venta se abrirá próximamente.</p>
            @endif

            <p class="mt-3 mb-0"><small class="text-muted">Los códigos solo dan acceso a datos históricos. No son décimos ni participaciones. Web independiente, sin relación con Loterías y Apuestas del Estado.</small></p>
        </div>
    </div>
</section>
