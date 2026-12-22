@extends('layouts.index')

@section('cuerpo')

@include('layouts.navFixed')

<main id="contenido">
    <section class="portada sobre-negro" id="home">
        <div class="ancho">
            <h1><span>Jon</span> <span>de Casa</span></h1>
            <p class="soy">
                <span class="sr-only">Soy analista, desarrollador y Tech Lead</span>
                <span aria-hidden="true">Soy <span class="escribe" data-palabras="analista,desarrollador,Tech Lead">analista, desarrollador y Tech Lead</span></span>
            </p>
            <p>Hago webs y aplicaciones a medida desde Madrid.</p>
            <div class="acciones">
                <a href="#contact" class="button">Hablemos</a>
                <a href="#projects" class="button button-linea">Ver proyectos</a>
            </div>
        </div>
    </section>

    <section class="seccion" id="about">
        <div class="ancho">
            <h2>Sobre mí</h2>
            <div class="sobre">
                <img src="{{ asset('img/jon_cara.jpg') }}" alt="Jon de Casa con los brazos cruzados" width="1080" height="720" loading="lazy">
                <div class="texto-largo">
                    <h3>Apasionado</h3>
                    <p>Recuerdo que lo primero que me llamó la atención cuando comencé mis estudios fue mi primer trabajo en C, un pequeño juego para un proyecto de clase, al que dediqué incansables horas para mejorarlo y añadirle detalles para hacerlo más interesante. Con esto descubrí qué es lo que más me gustaba.</p>
                    <p>Tengo la suerte de amar mi trabajo y disfrutar mucho desarrollándolo, por eso pongo mucho empeño en que todo quede perfecto.</p>
                    <p>Otra de mis inquietudes es viajar. Me gusta el deporte y soy una persona competitiva.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="seccion seccion-gris" id="services">
        <div class="ancho">
            <h2>Servicios</h2>
            <ul class="servicios">
                <li>
                    <h3>Diseño web</h3>
                    <p>La mejor manera de contactar y encontrar clientes es una buena web. ¿Tienes ya la tuya? O quizá, ¿quieres cambiarla?</p>
                </li>
                <li>
                    <h3>Aplicaciones a medida</h3>
                    <p>Busquemos una solución para agilizar y mejorar el trabajo y la eficiencia de tu día a día.</p>
                </li>
                <li>
                    <h3>Consultoría</h3>
                    <p>¿Mejorar la estructura del negocio? Tengo la solución.</p>
                </li>
            </ul>
        </div>
    </section>

    <section class="seccion" id="skills">
        <div class="ancho">
            <h2>Cómo trabajo</h2>
            <div class="oficio">
                <div>
                    <div class="texto-largo">
                        <p>He trabajado con Java y con .Net, pero prefiero PHP por su versatilidad y su comunidad. Me gusta el mundo web y la amplitud que brinda PHP. Este lenguaje me hace sentir muy cómodo.</p>
                        <p>Laravel me otorga esa posibilidad de desarrollo rápido, seguro e innovador.</p>
                    </div>
                    <a href="{{ asset('descargas/CV_Jon_Ander_de_Casa.pdf') }}" download class="button">Descargar CV</a>
                </div>
                <dl>
                    @foreach(['PHP' => 100, 'jQuery' => 90, 'Laravel' => 80, 'CSS' => 70] as $nombre => $nivel)
                        <div class="nivel">
                            <dt>{{ $nombre }}</dt>
                            <dd class="pista" aria-hidden="true"><i style="width: {{ $nivel }}%"></i></dd>
                            <dd class="valor">{{ $nivel }}%</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    <section class="seccion seccion-gris" id="projects">
        <div class="ancho">
            <h2>Mis proyectos</h2>
            <div class="proyectos">
                @foreach([
                    ['PokerHandsConverter', 'https://pokerhandsconverter.com/', 'pokerhandsconverter.svg', 'Convierte las manos de CoinPoker a un formato que PokerTracker 4 sabe leer.'],
                    ['MuralesMadrid', 'https://muralesmadrid.com/', 'muralesmadrid.png', 'Murales pintados a mano hechos por artistas en Madrid, con asesoramiento y presupuestos gratuitos.'],
                    ['GestióndeGastos', 'https://gestiondegastos.com/', 'gestiondegastos.png', 'Aplicación de finanzas personales para controlar ingresos y gastos.'],
                ] as [$nombre, $url, $logo, $texto])
                    <a class="proyecto" href="{{ $url }}" target="_blank" rel="noopener">
                        <div class="logo @if($logo === 'gestiondegastos.png') logo-oscuro @endif"><img src="{{ asset('img/'.$logo) }}" alt="" loading="lazy"></div>
                        <h3>{{ $nombre }}</h3>
                        <p>{{ $texto }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    @if($posts->isNotEmpty())
        <section class="seccion">
            <div class="ancho">
                <h2>Del blog</h2>
                <ul class="ultimos">
                    @foreach($posts as $post)
                        <li>
                            <a href="{{ url('blog/'.$post->slug) }}">
                                <strong>{{ $post->titulo }}</strong>
                                <time datetime="{{ date('Y-m-d', strtotime($post->fechaPublicacion)) }}">{{ date('d/m/Y', strtotime($post->fechaPublicacion)) }}</time>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ url('/blog') }}" class="button button-linea">Ver todo el blog</a>
            </div>
        </section>
    @endif

    <section class="seccion contacto sobre-negro" id="contact">
        <div class="ancho">
            <h2>Contacto</h2>
            <div class="rejilla">
                <div>
                    <p>Preguntar siempre fue mejor que suponer, además es totalmente gratis.</p>
                    <p>Si tienes cualquier duda acerca de una necesidad que pueda resolver, escríbeme con este formulario.</p>
                    <dl class="mt-4">
                        <dt>Ubicación</dt>
                        <dd>Madrid, España</dd>
                        <dt>Email</dt>
                        <dd><a href="mailto:contacto@jondecasa.com">contacto@jondecasa.com</a></dd>
                    </dl>
                </div>
                <form id="contact-form" method="post" action="{{ route('mail.contacto') }}">
                    @csrf
                    @if(session('success'))
                        <div class="alert alert-success" role="status" data-respuesta>{{ session('success') }}</div>
                    @elseif(session('error'))
                        <div class="alert alert-danger" role="alert" data-respuesta>{{ session('error') }}</div>
                    @elseif($errors->any())
                        <div class="alert alert-danger" role="alert" data-respuesta>Revisa los campos marcados.</div>
                    @endif
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="form_name">Nombre</label>
                            <input id="form_name" type="text" name="name" class="form-control" autocomplete="name" value="{{ old('name') }}" required>
                            @error('name')<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group col-md-6">
                            <label for="form_email">Email</label>
                            <input id="form_email" type="email" name="email" class="form-control" autocomplete="email" value="{{ old('email') }}" required>
                            @error('email')<p class="error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="form_subject">Asunto <span class="opcional">(opcional)</span></label>
                        <input id="form_subject" type="text" name="subject" class="form-control" value="{{ old('subject') }}">
                    </div>
                    <div class="form-group">
                        <label for="form_message">Mensaje</label>
                        <textarea id="form_message" name="message" class="form-control" rows="5" required>{{ old('message') }}</textarea>
                        @error('message')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="button">Enviar mensaje</button>
                </form>
            </div>
        </div>
    </section>
</main>
@endsection
