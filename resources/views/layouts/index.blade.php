<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#000000">
        @if (request()->is('loteria/pedido/*'))
            {{-- La siguiente página no debe recibir la dirección del pedido como origen. --}}
            <meta name="referrer" content="origin">
        @endif

        <!-- Favicon -->
        <link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg" sizes="16x16">

        @php $canonica = rtrim(config('app.url'), '/').request()->getPathInfo(); @endphp

        @hasSection('post')
            <title>@yield('titulo', config('app.name', 'Jon de Casa'))</title>
            <meta name="keywords" content="@yield('keywords')"/>
            <meta name="robots" content="index,follow"/>
            <meta name="description" content="@yield('resumen')">
            <link rel="canonical" href="{{ $canonica }}">
            <meta property="og:locale" content="es_ES">
            <meta property="og:type" content="article">
            <meta property="og:title" content="@yield('titulo', config('app.name', 'Jon de Casa'))">
            <meta property="og:description" content="@yield('resumen')">
            <meta property="og:url" content="{{ $canonica }}">
            <meta property="og:site_name" content="Jon de Casa">
            <meta property="article:published_time" content="@yield('publicado')">
            <meta property="article:modified_time" content="@yield('actualizado')">
            <meta property="og:updated_time" content="@yield('actualizado')">
            <meta property="og:image" content="@yield('header')">
            <meta property="og:image:secure_url" content="@yield('header')">
            @hasSection('ancho_imagen')
                <meta property="og:image:width" content="@yield('ancho_imagen')">
                <meta property="og:image:height" content="@yield('alto_imagen')">
            @endif
            <meta name="twitter:card" content="summary_large_image">
            <meta name="twitter:description" content="@yield('resumen')">
            <meta name="twitter:title" content="@yield('titulo', config('app.name', 'Jon de Casa'))">
            <meta name="twitter:image" content="@yield('header')">
        @else
            <title>@hasSection('titulo')@yield('titulo') | @endif Jon de Casa</title>
            <meta name="description" content="Jon de Casa, analista y desarrollador en Madrid. Webs y aplicaciones a medida.">
            @hasSection('sin_indexar')
                <meta name="robots" content="noindex,follow">
            @endif
        @endif

        {{-- El color elegido se aplica antes de pintar, para que no parpadee. --}}
        <script>
            try { var c = localStorage.getItem('color'); if (c && /^#[0-9a-f]{6}$/i.test(c)) document.documentElement.style.setProperty('--acento', c); } catch (e) {}
        </script>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=Literata:opsz,wght@7..72,400;7..72,600&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
        <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
    </head>
    <body>
        <a class="saltar" href="#contenido">Saltar al contenido</a>

        @yield('cuerpo')

        <footer class="pie sobre-negro">
            <div class="ancho">
                <span class="derechos">© 2021–{{ date('Y') }} Jon de Casa</span>
                <a href="{{ url('/blog/numeros-loteria-navidad') }}">Lotería de Navidad: consulta tu número</a>
                <a href="{{ url('/politica-privacidad') }}">Política de privacidad</a>
                <a href="{{ url('/politica-cookies') }}">Política de cookies</a>
                <a href="https://linkedin.com/in/jon-ander-de-casa-lombilla" target="_blank" rel="noopener">LinkedIn</a>
            </div>
        </footer>

        <button type="button" class="subir" aria-label="Volver arriba">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
        </button>

        @include('cookie-consent::index')
        <script src="{{ asset('js/general.js') }}?v={{ filemtime(public_path('js/general.js')) }}"></script>

        {{-- Cloudflare Web Analytics, sin cookies. La página del pedido queda fuera: su dirección da acceso a los códigos comprados. --}}
        @if (in_array(request()->getHost(), ['jondecasa.com', 'www.jondecasa.com']) && !request()->is('loteria/pedido/*'))
            <script type="module" src="https://static.cloudflareinsights.com/beacon.min.js" data-cf-beacon='{"token": "160a1acbf27f4f548c53764af7ffeb6b"}'></script>
        @endif
    </body>
</html>
