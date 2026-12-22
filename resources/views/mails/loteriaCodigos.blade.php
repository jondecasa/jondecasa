<p>Gracias por tu compra. Estos son tus códigos de consulta del histórico de la Lotería de Navidad:</p>

<ul>
    @foreach($pedido->codigos as $codigo)
        <li style="font-family: monospace; font-size: 16px;">{{ $codigo->codigo }}</li>
    @endforeach
</ul>

<p>Cada código sirve para consultar un número: <a href="{{ route('loteria.consultar') }}">{{ route('loteria.consultar') }}</a></p>

<p>Al comprar pediste recibir los códigos al momento y aceptaste que, por ello, pierdes el derecho de desistimiento.</p>

<p>Son códigos para consultar datos históricos. No son décimos ni participaciones de lotería.</p>
