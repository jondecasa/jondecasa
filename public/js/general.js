// Web pública: menú, color de la web, botón de subir y vuelta al formulario de contacto.
(function () {
    var menu = document.getElementById('navegacion');
    var boton = document.querySelector('.boton-menu');

    function abrir(abierto) {
        menu.classList.toggle('abierta', abierto);
        boton.setAttribute('aria-expanded', abierto);
        boton.setAttribute('aria-label', abierto ? 'Cerrar menú' : 'Abrir menú');
    }

    if (menu && boton) {
        boton.addEventListener('click', function () { abrir(!menu.classList.contains('abierta')); });
        menu.addEventListener('click', function (e) { if (e.target.closest('a')) abrir(false); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && menu.classList.contains('abierta')) { abrir(false); boton.focus(); }
        });
    }

    var muestras = document.querySelectorAll('.colores button');
    var raiz = document.documentElement;

    function marcar(color) {
        muestras.forEach(function (m) { m.setAttribute('aria-pressed', m.dataset.color === color); });
    }

    var guardado = null;
    try { guardado = localStorage.getItem('color'); } catch (e) { /* sin almacenamiento */ }
    marcar(guardado || '#800080');

    muestras.forEach(function (m) {
        m.addEventListener('click', function () {
            raiz.style.setProperty('--acento', m.dataset.color);
            marcar(m.dataset.color);
            try { localStorage.setItem('color', m.dataset.color); } catch (e) { /* sin almacenamiento */ }
        });
    });

    var subir = document.querySelector('.subir');
    if (subir) {
        window.addEventListener('scroll', function () {
            subir.classList.toggle('visible', window.scrollY > window.innerHeight);
        }, { passive: true });
        subir.addEventListener('click', function () { window.scrollTo({ top: 0 }); });
    }

    // Tras enviar el formulario, que se vea la respuesta.
    var respuesta = document.querySelector('#contact [data-respuesta]');
    if (respuesta) document.getElementById('contact').scrollIntoView();
})();
