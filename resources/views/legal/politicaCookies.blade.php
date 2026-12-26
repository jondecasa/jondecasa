@extends('layouts.index')

@section('titulo', 'Política de cookies')

@section('cuerpo')

@include('layouts.navFixed')

<main id="contenido" class="articulo prosa">
    <h1>Política de cookies</h1>
    <p>Última actualización: 26 de diciembre de 2026.</p>
    <p>Una cookie es un pequeño archivo que una web guarda en tu navegador para recordar algo entre una página y otra. Esta web solo usa las cookies técnicas necesarias para funcionar. No usa cookies de publicidad ni de seguimiento.</p>

    <h2>Cookies que usa esta web</h2>
    <ul>
        <li><strong>jon_de_casa_session</strong>: mantiene tu sesión mientras navegas. Dura 2 horas desde la última visita.</li>
        <li><strong>XSRF-TOKEN</strong>: protege los formularios para que otra web no pueda enviarlos en tu nombre. Dura 2 horas.</li>
        <li><strong>jondecasa_cookie_consent</strong>: recuerda que has aceptado el aviso de cookies, para no volver a mostrarlo. Dura lo que permita tu navegador.</li>
    </ul>
    <p>Además, si cambias el color de la web, tu elección se guarda en el almacenamiento local del navegador. No es una cookie y no se envía a ningún sitio.</p>

    <h2>Estadísticas de visitas</h2>
    <p>Para saber qué páginas se leen uso Cloudflare Web Analytics, que no utiliza cookies ni guarda nada en tu navegador. Cloudflare recibe datos como la página visitada, la página desde la que llegas, el tipo de navegador, el país y lo que tarda en cargar. Puedes leer cómo los trata en su <a href="https://www.cloudflare.com/es-es/privacypolicy/" target="_blank" rel="noopener">política de privacidad</a>.</p>

    <h2>Servicios de terceros</h2>
    <p>Los tipos de letra se cargan desde Google Fonts y parte de los estilos desde BootstrapCDN. Al pedir esos archivos, sus servidores reciben tu dirección IP y los datos habituales de tu navegador.</p>
    <p>Si compras códigos de la lotería, el pago se hace en la página de Stripe, que usa sus propias cookies según su <a href="https://stripe.com/es/legal/cookies-policy" target="_blank" rel="noopener">política de cookies</a>.</p>

    <h2>Cómo borrar o bloquear las cookies</h2>
    <p>Puedes hacerlo desde los ajustes de tu navegador. Si bloqueas las cookies técnicas, los formularios de la web pueden dejar de funcionar.</p>
    <ul>
        <li><a href="https://support.google.com/chrome/answer/95647?hl=es" target="_blank" rel="noopener">Chrome</a></li>
        <li><a href="https://support.mozilla.org/es/kb/Borrar%20cookies" target="_blank" rel="noopener">Firefox</a></li>
        <li><a href="https://support.apple.com/es-es/guide/safari/sfri11471/mac" target="_blank" rel="noopener">Safari</a></li>
        <li><a href="https://support.microsoft.com/es-es/edge" target="_blank" rel="noopener">Edge</a></li>
    </ul>

    <p>Si tienes dudas sobre esta política, puedes escribirme por <a href="https://linkedin.com/in/jon-ander-de-casa-lombilla" target="_blank" rel="noopener">LinkedIn</a>.</p>
</main>
@endsection
