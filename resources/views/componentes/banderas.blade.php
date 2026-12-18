{{-- Selector de idioma: banderas de Argentina (español) y Estados Unidos (inglés). La activa se resalta; el cambio recuerda la elección. --}}
<nav class="banderas" aria-label="Idioma / Language">
    <a href="{{ route('idioma.cambiar', 'es') }}" class="{{ app()->getLocale() === 'es' ? 'activa' : '' }}" title="Español (Argentina)" lang="es" hreflang="es"><img src="{{ asset('img/bandera-ar.svg') }}" alt="Español" width="30" height="20"></a>
    <a href="{{ route('idioma.cambiar', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'activa' : '' }}" title="English (United States)" lang="en" hreflang="en"><img src="{{ asset('img/bandera-us.svg') }}" alt="English" width="30" height="20"></a>
</nav>
