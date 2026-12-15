<?php

namespace App\Nucleo\Seguridad;

/**
 * Captcha propio, sin servicios externos ni librerias: un codigo de 5 digitos dibujado como imagen SVG
 * con trazos de 7 segmentos (no hay <text>, asi que no se puede leer parseando el archivo), cada digito
 * con rotacion, desplazamiento y color distintos, mas lineas y puntos de ruido.
 *
 * - El codigo NO viaja al navegador: en la sesion queda solo su HMAC (clave de la app).
 * - Es de un solo uso (se consume al verificar, acierte o no) y vence a los 5 minutos.
 * - Es una barrera mas, no la unica: convive con limites de intentos, token de tiempo, honeypot y bloqueo de cuenta.
 */
class Captcha
{
    private const SESION_HASH = 'captcha_hash';
    private const SESION_VENCE = 'captcha_vence';

    /** Segmentos encendidos por digito (a=arriba, b=arriba-der, c=abajo-der, d=abajo, e=abajo-izq, f=arriba-izq, g=medio). */
    private const DIGITOS = [
        0 => 'abcdef', 1 => 'bc', 2 => 'abdeg', 3 => 'abcdg', 4 => 'bcfg',
        5 => 'acdfg', 6 => 'acdefg', 7 => 'abc', 8 => 'abcdefg', 9 => 'abcdfg',
    ];

    /** Crea un desafio nuevo (reemplaza el anterior) y devuelve la imagen SVG. */
    public static function generar(): string
    {
        $codigo = (string) random_int(10000, 99999);
        session([self::SESION_HASH => self::hash($codigo), self::SESION_VENCE => time() + 300]);

        return self::dibujar($codigo);
    }

    /** Comprueba la respuesta. Consume el desafio: un segundo intento con el mismo desafio siempre falla. */
    public static function verificar(?string $respuesta): bool
    {
        $esperado = session()->pull(self::SESION_HASH);
        $vence = (int) session()->pull(self::SESION_VENCE);
        $respuesta = preg_replace('/\s+/', '', (string) $respuesta);

        if (! $esperado || $vence < time() || ! preg_match('/^\d{5}$/', $respuesta)) {
            return false;
        }

        return hash_equals($esperado, self::hash($respuesta));
    }

    private static function hash(string $codigo): string
    {
        return hash_hmac('sha256', $codigo, (string) config('app.key'));
    }

    /** Dibuja el codigo como trazos de 7 segmentos con giro, color y ruido, sin usar texto, y devuelve el SVG. */
    private static function dibujar(string $codigo): string
    {
        $ancho = 230;
        $alto = 76;
        $colores = ['#1b4aa0', '#7a1f1f', '#1f5f3a', '#5a2a82', '#8a5a00', '#222222'];
        $r = fn (int $a, int $b) => random_int($a, $b);

        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"$ancho\" height=\"$alto\" viewBox=\"0 0 $ancho $alto\"><rect width=\"100%\" height=\"100%\" fill=\"#f3f5f9\"/>";

        // Ruido de fondo (detras de los digitos).
        for ($i = 0; $i < 7; $i++) {
            $svg .= sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="%s" stroke-width="%d" opacity="0.45"/>',
                $r(0, $ancho), $r(0, $alto), $r(0, $ancho), $r(0, $alto), $colores[$r(0, 5)], $r(1, 2));
        }

        // Digitos de 7 segmentos con jitter.
        $w = 22; $h = 20;
        $puntos = [
            'a' => [0, 0, $w, 0], 'b' => [$w, 0, $w, $h], 'c' => [$w, $h, $w, 2 * $h], 'd' => [0, 2 * $h, $w, 2 * $h],
            'e' => [0, $h, 0, 2 * $h], 'f' => [0, 0, 0, $h], 'g' => [0, $h, $w, $h],
        ];
        foreach (str_split($codigo) as $n => $digito) {
            $x = 18 + $n * 40 + $r(-3, 3);
            $y = 14 + $r(-4, 4);
            $giro = $r(-14, 14);
            $color = $colores[$r(0, 5)];
            $svg .= sprintf('<g transform="translate(%d %d) rotate(%d 11 20)" stroke="%s" stroke-width="%d" stroke-linecap="round" fill="none">', $x, $y, $giro, $color, $r(3, 4));
            foreach (str_split(self::DIGITOS[(int) $digito]) as $segmento) {
                [$x1, $y1, $x2, $y2] = $puntos[$segmento];
                $svg .= sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d"/>', $x1 + $r(-2, 2), $y1 + $r(-2, 2), $x2 + $r(-2, 2), $y2 + $r(-2, 2));
            }
            $svg .= '</g>';
        }

        // Ruido por encima: lineas finas que cruzan los digitos y puntos sueltos.
        for ($i = 0; $i < 4; $i++) {
            $svg .= sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="%s" stroke-width="1.2" opacity="0.7"/>',
                $r(0, $ancho), $r(0, $alto), $r(0, $ancho), $r(0, $alto), $colores[$r(0, 5)]);
        }
        for ($i = 0; $i < 40; $i++) {
            $svg .= sprintf('<circle cx="%d" cy="%d" r="1" fill="%s"/>', $r(0, $ancho), $r(0, $alto), $colores[$r(0, 5)]);
        }

        return $svg . '</svg>';
    }
}
