<?php

namespace App\Nucleo\Idioma;

/*
 * EXTRACTOR DE TEXTOS TRADUCIBLES: recorre las vistas Blade y los mensajes de los controladores/servicios y devuelve los fragmentos de texto
 * en espanol que ve el usuario. Un "fragmento" es el texto que queda entre una expresion dinamica ({{ }}, @if, etc.) y la siguiente, porque
 * en la respuesta renderizada esos pedazos aparecen intactos y se pueden traducir por reemplazo (ver TraductorHtml). El comando
 * `php artisan idioma:extraer` agrega a lang/en.json los fragmentos nuevos (sin traduccion) y `idioma:faltantes` los lista.
 */
class ExtractorTextos
{
    /** Palabras sueltas armadas en tiempo de ejecucion (ucfirst, nombres de dias, medios de pago...) que el escaneo no puede ver. */
    public const ADICIONALES = ['Transferencia', 'Cheque', 'Efectivo', 'Otro', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo', 'Diaria', 'Semanal', 'Mensual',
        'lun', 'mar', 'mié', 'jue', 'vie', 'sáb', 'dom', 'Manual', 'Programado', 'Nunca', 'Sin pagos', 'Pausar', 'Activar', 'Sí', 'No'];

    /** Todos los fragmentos de las vistas y de los mensajes PHP, sin repetir, ordenados. */
    public function todos(): array
    {
        $t = array_merge($this->vistas(), $this->mensajesPhp(), self::ADICIONALES);

        return collect($t)->map(fn ($x) => $this->limpiar($x))->filter(fn ($x) => $this->esTexto($x))->unique()->sort()->values()->all();
    }

    /** Fragmentos de las vistas Blade: texto entre expresiones y etiquetas, atributos visibles y literales de las expresiones. */
    public function vistas(): array
    {
        $salida = [];
        foreach ($this->archivos(resource_path('views'), 'blade.php') as $f) {
            $s = file_get_contents($f);
            $s = preg_replace(['/\{\{--.*?--\}\}/s', '/@php.*?@endphp/s', '/<script.*?<\/script>/s', '/<style.*?<\/style>/s'], '', $s);
            // Literales de texto dentro de expresiones ({{ }}, {!! !!} y directivas con parentesis): 'Sí' : 'No', @section('titulo', '...').
            preg_match_all('/\{\{(.*?)\}\}|\{!!(.*?)!!\}|@(?:section|yield|include|if|elseif|forelse|foreach|can)\s*\(((?:[^()]|\((?:[^()]|\([^()]*\))*\))*)\)/s', $s, $m);
            foreach (array_merge($m[1], $m[2], $m[3]) as $expr) {
                $salida = array_merge($salida, $this->literales($expr));
            }
            $s = preg_replace('/\{\{.*?\}\}|\{!!.*?!!\}/s', "\x01", $s);
            $s = preg_replace('/@(?:[a-zA-Z]+)(?:\s*\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\))?/', "\x01", $s);
            preg_match_all('/\b(?:placeholder|title|aria-label|alt|data-confirmar)="([^"<>]*)"/', $s, $a);
            $salida = array_merge($salida, $a[1]);
            $s = preg_replace('/<[^>]*>/', "\x01", $s);
            $salida = array_merge($salida, explode("\x01", $s));
        }

        return $salida;
    }

    /** Mensajes en PHP que llegan a pantalla: excepciones de negocio, avisos (ok/error), errores de validacion y abort(). */
    public function mensajesPhp(): array
    {
        $salida = [];
        foreach ($this->archivos(app_path(), 'php') as $f) {
            $s = file_get_contents($f);
            preg_match_all('/(?:OperacionNoPermitida\(|->with\(\'(?:ok|error)\',|withErrors\(\[|abort\(\d+,|ValidationException::withMessages\(\[|\'(?:message|mensaje|detalle|aviso)\'\s*=>)\s*((?:[^;]|\n){0,400}?)(?:\);|\]\)|\],)/', $s, $m);
            foreach ($m[1] as $expr) {
                $salida = array_merge($salida, $this->literales($expr));
            }
        }

        return $salida;
    }

    /** Literales de texto entre comillas dentro de una expresion PHP/Blade (partes de una concatenacion incluidas). */
    private function literales(string $expr): array
    {
        preg_match_all('/\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)"/s', $expr, $m);

        return array_map(fn ($a, $b) => stripcslashes($a !== '' ? $a : $b), $m[1], $m[2]);
    }

    /** Quita espacios y entidades del borde pero respeta el contenido interno. */
    private function limpiar(string $x): string
    {
        return trim(html_entity_decode($x, ENT_QUOTES | ENT_HTML5), " \t\n\r\0\x0B\xC2\xA0");
    }

    /** Si el fragmento es prosa para el usuario y no un identificador, ruta, clase CSS, simbolo suelto o dato. */
    public function esTexto(string $x): bool
    {
        if (mb_strlen($x) < 2 || ! preg_match('/\p{L}{2}/u', $x)) {
            return false;
        }
        if (preg_match('/^[a-z0-9_.\-\/:#@*\[\]<>=%{}()\'" ,;]+$/', $x) && ! str_contains($x, ' ')) {
            return false;                                              // identificadores, rutas, clases, selectores
        }
        if (preg_match('/^[a-z0-9_.\-\/:#@]+$/', $x) || str_contains($x, '$') || str_contains($x, '::') || str_contains($x, '->') || preg_match('/^(select|from|where|http|www\.)/i', $x)) {
            return false;
        }
        if (preg_match('/^[a-z]+(_[a-z]+)+$/', $x) || preg_match('/^[a-z]+\.[a-z_.]+$/', $x)) {
            return false;                                              // route names y codigos de estado
        }

        return true;
    }

    /** Archivos con la extension dada, recursivo. */
    private function archivos(string $dir, string $ext): array
    {
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        $r = [];
        foreach ($it as $f) {
            if (str_ends_with($f->getFilename(), $ext)) {
                $r[] = $f->getPathname();
            }
        }
        sort($r);

        return $r;
    }
}
