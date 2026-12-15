<?php

namespace App\Nucleo\Seguridad;

use Closure;
use Illuminate\Http\Request;

/**
 * Cabeceras de seguridad en todas las respuestas web:
 *  - CSP: solo recursos propios, sin scripts en linea, sin iframes (anti XSS y clickjacking).
 *  - X-Frame-Options/X-Content-Type-Options/Referrer-Policy/Permissions-Policy: endurecimiento del navegador.
 *  - HSTS cuando se sirve por HTTPS.
 *  - Cache-Control: no-store, para que las pantallas con datos no queden en cache del navegador/proxies.
 */
class CabecerasSeguridad
{
    /**
     * Agrega a toda respuesta las cabeceras de seguridad: CSP, anti-iframe, nosniff, no-store y HSTS
     * bajo HTTPS.
     */
    public function handle(Request $peticion, Closure $siguiente)
    {
        $respuesta = $siguiente($peticion);

        $respuesta->headers->set('Content-Security-Policy',
            "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; "
            . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        $respuesta->headers->set('X-Frame-Options', 'DENY');
        $respuesta->headers->set('X-Content-Type-Options', 'nosniff');
        $respuesta->headers->set('Referrer-Policy', 'same-origin');
        $respuesta->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $respuesta->headers->set('Cache-Control', 'no-store, private');
        if ($peticion->isSecure()) {
            $respuesta->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $respuesta;
    }
}
