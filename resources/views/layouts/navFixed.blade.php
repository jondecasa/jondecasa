<header class="cabecera sobre-negro">
    <div class="ancho">
        <a class="marca" href="{{ route('landing') }}">Jon de Casa</a>
        <nav aria-label="Principal">
            <ul class="navegacion" id="navegacion">
                <li><a href="{{ url('/') }}#about">Sobre mí</a></li>
                <li><a href="{{ url('/') }}#services">Servicios</a></li>
                <li><a href="{{ url('/') }}#projects">Proyectos</a></li>
                <li><a href="{{ url('/blog') }}" @if(request()->is('blog*')) aria-current="page" @endif>Blog</a></li>
                <li><a href="{{ url('/') }}#contact">Contacto</a></li>
            </ul>
        </nav>
        <div class="colores" role="group" aria-label="Color de la web">
            <button type="button" data-color="#800080" style="--muestra: #a32ca3" aria-label="Morado" aria-pressed="true"></button>
            <button type="button" data-color="#c11b17" style="--muestra: #e0342f" aria-label="Rojo" aria-pressed="false"></button>
            <button type="button" data-color="#c2410c" style="--muestra: #f76a02" aria-label="Naranja" aria-pressed="false"></button>
            <button type="button" data-color="#0f7a34" style="--muestra: #1faa4f" aria-label="Verde" aria-pressed="false"></button>
        </div>
        <button type="button" class="boton-menu" aria-controls="navegacion" aria-expanded="false" aria-label="Abrir menú">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
        </button>
    </div>
</header>
