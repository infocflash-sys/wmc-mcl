<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * REGLAS DE DESARROLLO hechas pruebas: si alguien (o yo) las incumple, la suite falla.
 *  1. Todo archivo explica para que sirve (comentario de cabecera, en espanol, para personas).
 *  2. Todo metodo no trivial lleva su comentario: que hace y, si corresponde, la regla de negocio.
 *  3. Ningun archivo supera el maximo de lineas: se separa por funcion (un archivo = una responsabilidad).
 *  4. Cada vista, hoja de estilos y script del front empieza con su comentario.
 */
class EstructuraCodigoTest extends TestCase
{
    /** Maximo de lineas por archivo de codigo. Si hace falta mas, se parte por funcion en archivos con nombre propio. */
    private const MAX_LINEAS = 300;

    /** Migraciones que trae el framework y no escribimos nosotros. */
    private const AJENOS = ['0001_01_01_000001_create_cache_table.php', '0001_01_01_000002_create_jobs_table.php', 'console.php'];

    /** Archivos PHP propios: aplicacion, rutas, migraciones y seeders. */
    private function archivosPhp(): array
    {
        $lista = [];
        foreach (['app', 'routes', 'database/migrations', 'database/seeders'] as $carpeta) {
            foreach (File::allFiles(base_path($carpeta)) as $f) {
                if ($f->getExtension() === 'php' && ! in_array($f->getFilename(), self::AJENOS, true)) {
                    $lista[str_replace('\\', '/', substr($f->getPathname(), strlen(base_path()) + 1))] = $f->getContents();
                }
            }
        }
        ksort($lista);

        return $lista;
    }

    public function test_todo_archivo_php_tiene_comentario_de_cabecera(): void
    {
        $sin = [];
        foreach ($this->archivosPhp() as $ruta => $codigo) {
            // La cabecera es un comentario que aparece ANTES de la primera declaracion de clase, de rutas o de datos.
            if (! preg_match('/^(?:abstract\s+|final\s+)?(?:class|trait|interface)\s|^return new class|^Route::|^\$\w+\s*=|^return \[|^foreach\s*\(/m', $codigo, $m, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            if (! str_contains(substr($codigo, 0, $m[0][1]), '/*')) {
                $sin[] = $ruta;
            }
        }
        $this->assertSame([], $sin, "Archivos sin comentario de cabecera:\n" . implode("\n", $sin));
    }

    public function test_todo_metodo_no_trivial_tiene_comentario(): void
    {
        $sin = [];
        foreach ($this->archivosPhp() as $ruta => $codigo) {
            if (str_starts_with($ruta, 'database/migrations') || str_starts_with($ruta, 'routes')) {
                continue;   // las migraciones llevan su explicacion en la cabecera (up/down son siempre los mismos)
            }
            preg_match_all('/((?:\/\*\*.*?\*\/|\/\/[^\n]*)\s*\n)?(\s*)((?:public|protected|private)(?:\s+static)?\s+function\s+(\w+)\s*\([^)]*\)[^{;]*)\{(.*?)\n    \}/s', $codigo, $metodos, PREG_SET_ORDER);
            foreach ($metodos as $x) {
                if (substr_count($x[5], "\n") >= 4 && trim($x[1]) === '') {   // 4 o mas lineas y sin comentario justo encima
                    $sin[] = "{$ruta}::{$x[4]}";
                }
            }
        }
        $this->assertSame([], $sin, "Metodos sin comentario:\n" . implode("\n", $sin));
    }

    public function test_ningun_archivo_supera_el_maximo_de_lineas(): void
    {
        $largos = [];
        $carpetas = ['app', 'routes', 'database/migrations', 'database/seeders', 'resources/views', 'public/js', 'public/css'];
        foreach ($carpetas as $carpeta) {
            foreach (File::allFiles(base_path($carpeta)) as $f) {
                $n = substr_count($f->getContents(), "\n") + 1;
                if ($n > self::MAX_LINEAS && ! in_array($f->getFilename(), self::AJENOS, true)) {
                    $largos[] = str_replace('\\', '/', substr($f->getPathname(), strlen(base_path()) + 1)) . " ({$n} lineas)";
                }
            }
        }
        $this->assertSame([], $largos, 'Archivos que superan ' . self::MAX_LINEAS . " lineas (separar por funcion):\n" . implode("\n", $largos));
    }

    public function test_vistas_estilos_y_scripts_empiezan_con_su_comentario(): void
    {
        $sin = [];
        foreach (File::allFiles(base_path('resources/views')) as $f) {
            if (str_ends_with($f->getFilename(), '.blade.php') && ! str_starts_with(ltrim($f->getContents()), '{{--')) {
                $sin[] = 'resources/views/' . str_replace('\\', '/', $f->getRelativePathname());
            }
        }
        foreach (['public/js', 'public/css'] as $carpeta) {
            foreach (File::allFiles(base_path($carpeta)) as $f) {
                if (! str_starts_with(ltrim($f->getContents()), '/*')) {
                    $sin[] = "{$carpeta}/" . $f->getRelativePathname();
                }
            }
        }
        $this->assertSame([], $sin, "Sin comentario inicial:\n" . implode("\n", $sin));
    }
}
