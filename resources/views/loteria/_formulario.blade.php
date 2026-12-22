@if($errors->has('codigo') || $errors->has('numero'))
    <div class="alert alert-danger">{{ $errors->first('codigo') ?: $errors->first('numero') }}</div>
@endif

<form method="POST" action="{{ route('loteria.consultar.enviar') }}">
    @csrf
    <div class="form-row">
        <div class="form-group col-md-6">
            <label for="numero">Número ({{ config('loteria.cifras') }} cifras)</label>
            <input type="text" id="numero" name="numero" class="form-control" inputmode="numeric" pattern="[0-9]+" minlength="{{ config('loteria.cifras') }}" maxlength="{{ config('loteria.cifras') }}" value="{{ empty($vacio) ? old('numero', request('numero')) : '' }}" required>
        </div>
        <div class="form-group col-md-6">
            <label for="codigo">Tu código</label>
            <input type="text" id="codigo" name="codigo" class="form-control" value="{{ empty($vacio) ? old('codigo', request('codigo')) : '' }}" placeholder="XXXX-XXXX-XXXX" required autocomplete="off">
        </div>
    </div>
    <p class="text-muted">Cada código se queda asociado al primer número que consultes.</p>
    <button type="submit" class="btn button button-alt">Consultar</button>
</form>
