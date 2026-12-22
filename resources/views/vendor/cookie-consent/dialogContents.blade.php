<div class="js-cookie-consent cookie-consent" role="region" aria-label="Cookies">
    <span class="cookie-consent__message">{!! trans('cookie-consent::texts.message') !!}</span>
    <div class="fila">
        <button type="button" class="js-cookie-consent-agree cookie-consent__agree button button-medium">
            {{ trans('cookie-consent::texts.agree') }}
        </button>
        <a href="{{ url('/politica-cookies') }}">Política de cookies</a>
    </div>
</div>
