<?php

namespace App\Nucleo\Idioma;

/*
 * TRADUCTOR DE LA RESPUESTA HTML (espanol -> ingles). Las pantallas se escriben en espanol; cuando el usuario elige ingles, cada respuesta HTML
 * se traduce antes de salir usando el diccionario lang/en.json (se mantiene con `php artisan idioma:extraer`). Reglas:
 *  - Solo se tocan los textos visibles y atributos de ayuda (placeholder, title, aria-label, alt, data-etiqueta, data-grupo); nunca scripts, estilos,
 *    areas de texto ni las etiquetas en si.
 *  - Un texto que coincide entero con una entrada se traduce completo; si no, se reemplazan los fragmentos conocidos que contiene (el texto fijo
 *    que rodea a los datos), de mas largo a mas corto y sin cortar palabras.
 *  - Lo que no esta en el diccionario queda en espanol (nunca falla la pantalla).
 */
class TraductorHtml
{
    private static ?array $exacto = null;
    private static array $patrones = [];

    /** Carga el diccionario (solo entradas traducidas) y arma el patron de fragmentos una vez por proceso. */
    private function cargar(): void
    {
        if (self::$exacto !== null) {
            return;
        }
        $ruta = base_path('lang/en.json');
        $d = is_file($ruta) ? array_filter(json_decode(file_get_contents($ruta), true) ?: [], fn ($v) => $v !== '') : [];
        self::$exacto = $d;
        $claves = array_filter(array_keys($d), fn ($k) => mb_strlen($k) >= 6 || str_contains($k, ' '));
        usort($claves, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        // Se trocea en grupos de 150 (de mas largo a mas corto): una sola alternancia de miles de textos excede el limite de PCRE.
        self::$patrones = array_map(fn ($g) => '/(?<![\p{L}\p{N}])(?:' . implode('|', array_map(fn ($k) => preg_quote($k, '/'), $g)) . ')(?![\p{L}\p{N}])/u', array_chunk($claves, 150));
    }

    /** Olvida el diccionario cargado (para las pruebas, que cambian el archivo). */
    public static function reiniciar(): void
    {
        self::$exacto = null;
        self::$patrones = [];
    }

    /** Traduce un texto suelto: coincidencia exacta o por fragmentos. */
    public function texto(string $t): string
    {
        $this->cargar();
        $nucleo = trim($t, " \t\n\r\xC2\xA0");
        if ($nucleo === '') {
            return $t;
        }
        $decodificado = html_entity_decode($nucleo, ENT_QUOTES | ENT_HTML5);
        if (isset(self::$exacto[$decodificado])) {
            return str_replace($nucleo, htmlspecialchars(self::$exacto[$decodificado], ENT_NOQUOTES), $t);
        }
        $nuevo = $decodificado;
        foreach (self::$patrones as $p) {
            $nuevo = preg_replace_callback($p, fn ($m) => htmlspecialchars(self::$exacto[$m[0]] ?? $m[0], ENT_NOQUOTES), $nuevo) ?? $nuevo;
        }

        return $nuevo === null || $nuevo === $decodificado ? $t : str_replace($nucleo, $nuevo, $t);
    }

    /** Traduce un documento HTML completo. */
    public function html(string $html): string
    {
        $partes = preg_split('/(<!--.*?-->|<[^>]+>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        $salida = '';
        $omitir = null;                                              // dentro de script/style/textarea no se traduce
        foreach ($partes as $p) {
            if ($p === '') {
                continue;
            }
            if ($p[0] === '<' && ! str_starts_with($p, '<!--')) {
                if ($omitir) {
                    $omitir = preg_match('/^<\/' . $omitir . '\b/i', $p) ? null : $omitir;
                    $salida .= $p;
                    continue;
                }
                if (preg_match('/^<(script|style|textarea)\b/i', $p, $m) && ! str_ends_with($p, '/>')) {
                    $omitir = strtolower($m[1]);
                }
                $salida .= $this->atributos($p);
                continue;
            }
            $salida .= ($omitir || str_starts_with($p, '<!--')) ? $p : $this->texto($p);
        }

        return $salida;
    }

    /** Traduce los atributos de ayuda de una etiqueta. */
    private function atributos(string $etiqueta): string
    {
        return preg_replace_callback('/\b(placeholder|title|aria-label|alt|data-etiqueta|data-grupo)="([^"]*)"/', fn ($m) => $m[1] . '="' . str_replace('"', '&quot;', $this->texto($m[2])) . '"', $etiqueta);
    }
}
