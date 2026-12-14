<?php

/*
|--------------------------------------------------------------------------
| Seguridad de acceso (login, recuperacion de clave, anti-automatizacion)
|--------------------------------------------------------------------------
| Todo se puede ajustar por variables de entorno. Los valores por defecto son los de PRODUCCION
| (estrictos); en desarrollo/pruebas se relajan en .env / phpunit.xml.
*/
return [
    // Rechaza clientes de scripts/automatizacion (curl, python, headless, selenium, bots...) y los que no mandan User-Agent.
    'bloquear_automatizacion' => (bool) env('SEGURIDAD_BLOQUEAR_AUTOMATIZACION', true),

    // Tras cuantos fallos de ingreso desde una misma IP (en 15 min) se exige resolver el captcha.
    'captcha_tras_fallos' => (int) env('SEGURIDAD_CAPTCHA_TRAS_FALLOS', 3),

    // Los formularios publicos llevan un token con la hora de emision: un envio mas rapido que esto es un robot.
    'exigir_token_formulario' => (bool) env('SEGURIDAD_EXIGIR_TOKEN_FORMULARIO', true),
    'tiempo_minimo_formulario' => (int) env('SEGURIDAD_TIEMPO_MINIMO_FORMULARIO', 2),     // segundos
    'tiempo_maximo_formulario' => (int) env('SEGURIDAD_TIEMPO_MAXIMO_FORMULARIO', 7200),  // segundos (2 h)

    // Pedidos POST por minuto y por IP a login y recuperacion de clave.
    'max_posts_por_minuto' => (int) env('SEGURIDAD_MAX_POSTS_MINUTO', 20),
];
