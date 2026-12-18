<?php

namespace App\Console\Commands;

use App\Nucleo\Idioma\ExtractorTextos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Agrega a lang/en.json los textos en espanol nuevos (vistas, mensajes y catalogos de la base) con la traduccion vacia, y lista los que faltan traducir. */
class ExtraerTextosIdioma extends Command
{
    protected $signature = 'idioma:extraer {--faltantes : solo listar lo que falta traducir, sin modificar el archivo}';
    protected $description = 'Actualiza el diccionario español→inglés (lang/en.json) con los textos nuevos de la plataforma';

    /** Columnas de catalogos de la base que se muestran en pantalla (tabla => columnas de texto). */
    private const CATALOGOS = ['estados' => ['nombre', 'descripcion'], 'permisos' => ['nombre'], 'roles' => ['nombre', 'descripcion'], 'numeraciones' => ['nombre', 'descripcion'],
        'parametros' => ['nombre', 'descripcion'], 'modulos' => ['nombre'], 'tarifa_conceptos' => ['nombre']];

    /** Combina lo extraido con lo ya traducido y guarda el archivo (o solo informa con --faltantes). */
    public function handle(ExtractorTextos $x): int
    {
        $ruta = base_path('lang/en.json');
        $actual = is_file($ruta) ? json_decode(file_get_contents($ruta), true) : [];
        $nuevos = array_merge($x->todos(), $this->catalogos($x));
        $dic = $actual;
        foreach ($nuevos as $t) {
            $dic[$t] ??= '';
        }
        ksort($dic);
        $faltan = array_keys(array_filter($dic, fn ($v) => $v === ''));
        if ($this->option('faltantes')) {
            foreach ($faltan as $f) {
                $this->line($f);
            }
        } else {
            if (! is_dir(dirname($ruta))) {
                mkdir(dirname($ruta), 0775, true);
            }
            file_put_contents($ruta, json_encode($dic, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
        }
        $this->info(count($dic) . ' textos en el diccionario; sin traducir: ' . count($faltan));

        return self::SUCCESS;
    }

    /** Textos de los catalogos de la base (estados, permisos, roles...) que aparecen en pantallas de administracion. */
    private function catalogos(ExtractorTextos $x): array
    {
        $r = [];
        foreach (self::CATALOGOS as $tabla => $cols) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }
            foreach ($cols as $c) {
                if (Schema::hasColumn($tabla, $c)) {
                    $r = array_merge($r, DB::table($tabla)->whereNotNull($c)->distinct()->pluck($c)->all());
                }
            }
        }

        return array_values(array_filter(array_map('trim', $r), fn ($t) => $x->esTexto($t)));
    }
}
