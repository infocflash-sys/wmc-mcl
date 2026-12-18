<?php

namespace App\Nucleo\Idioma;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/*
 * IDIOMA DE LA INTERFAZ (pedido del usuario 2026-12-18): espanol (Argentina) o ingles (Estados Unidos), elegido con las banderas de la barra superior.
 * La eleccion se guarda en la sesion y en una cookie de un ano (para recordarla al volver a entrar). Con ingles activo, las respuestas HTML pasan
 * por TraductorHtml. Los datos de las personas (nombres de clientes, referencias) no se tocan.
 */
class FijarIdioma
{
    public const IDIOMAS = ['es', 'en'];

    /** Determina el idioma (sesion, luego cookie, luego espanol) y traduce la respuesta HTML si es ingles. */
    public function handle(Request $peticion, Closure $siguiente): Response
    {
        $idioma = $peticion->session()->get('idioma') ?: $peticion->cookie('idioma');
        $idioma = in_array($idioma, self::IDIOMAS, true) ? $idioma : 'es';
        app()->setLocale($idioma);
        $r = $siguiente($peticion);
        if ($idioma === 'en' && ! $r->isRedirection() && str_contains((string) $r->headers->get('Content-Type'), 'text/html') && is_string($r->getContent())) {
            $r->setContent(app(TraductorHtml::class)->html($r->getContent()));
        }

        return $r;
    }
}
