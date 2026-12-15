<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Documenta la estructura REAL de la base de datos leyendo information_schema (nunca a mano): tablas por modulo, columnas,
 * claves foraneas, protecciones (triggers de no-borrado y de transiciones, CHECK) y un diagrama de relaciones.
 * Uso: php artisan wms:estructura-db   → escribe docs/ESTRUCTURA_DB.md. Solo lectura.
 */
class DocumentarEstructuraDb extends Command
{
    protected $signature = 'wms:estructura-db {--salida=docs/ESTRUCTURA_DB.md}';
    protected $description = 'Genera docs/ESTRUCTURA_DB.md con las tablas, sus relaciones y protecciones, leyendo la base real';

    /** Para que sirve cada tabla (lo unico escrito a mano: el resto sale de la base). */
    private const DESCRIPCION = [
        'estados' => 'Catalogo unico de estados por tipo de elemento (usuario, vuelo, guia...)',
        'estado_transiciones' => 'Maquina de estados en datos: a que estado puede pasar cada estado',
        'historial_estados' => 'Linea de tiempo inmutable de cada cambio de estado (quien, cuando, motivo)',
        'auditoria_movimientos' => 'Bitacora inmutable de todo movimiento (antes/despues, IP, motivo)',
        'modulos' => 'Modulos del sistema (administracion, aereo, almacen, maritimo)',
        'roles' => 'Roles (ambito interno o cliente)',
        'permisos' => 'Permisos modulo.recurso.accion (algunos marcados externos)',
        'rol_permiso' => 'Que permisos tiene cada rol (quitar = inactivo)',
        'usuarios' => 'Usuarios; los externos pertenecen a UN cliente',
        'usuario_rol' => 'Que roles tiene cada usuario (quitar = inactivo)',
        'recuperaciones_clave' => 'Enlaces de recuperacion de clave (solo el hash, de un solo uso)',
        'parametros' => 'Parametros de configuracion con tipo, rango y valor por defecto',
        'numeraciones' => 'Contadores de documentos (factura, recibo...), solo avanzan',
        'correcciones' => 'Libro inmutable de correcciones de campos y estados forzados',
        'puntos_no_retorno' => 'Reglas editables: desde que estado ya no se corrige',
        'clientes' => 'Maestro unico de clientes',
        'cliente_contactos' => 'Contactos de un cliente (uno principal)',
        'cliente_direcciones' => 'Direcciones de un cliente (fiscal, comercial, entrega, retiro)',
        'aerolineas' => 'Aerolineas y su prefijo de guia',
        'aeropuertos' => 'Aeropuertos con zona horaria',
        'aereo_tipos_booking' => 'Catalogo de tipos de booking',
        'aereo_tipos_carga' => 'Catalogo de tipos de carga de una recepcion',
        'aereo_vuelos' => 'Vuelos de una aerolinea (horas en UTC)',
        'aereo_bookings' => 'Reservas de un cliente en un vuelo',
        'aereo_guias' => 'Guias aereas (AWB): unidad que se recibe y despacha',
        'aereo_recepciones' => 'Recepcion fisica de una guia en bodega',
        'aereo_bultos' => 'Bultos escaneados en una recepcion (nunca se borran: se anulan)',
        'aereo_clientes_config' => 'Configuracion aerea de cada cliente',
        'sessions' => 'Sesiones del framework (unica excepcion a no-borrado)',
        'cache' => 'Cache del framework', 'cache_locks' => 'Bloqueos de cache del framework',
        'jobs' => 'Cola de trabajos del framework', 'job_batches' => 'Lotes de trabajos del framework', 'failed_jobs' => 'Trabajos fallidos del framework',
        'migrations' => 'Registro de migraciones aplicadas',
    ];

    private const GRUPOS = [
        'Nucleo: estados, auditoria y correcciones' => ['estados', 'estado_transiciones', 'historial_estados', 'auditoria_movimientos', 'correcciones', 'puntos_no_retorno'],
        'Acceso y configuracion' => ['modulos', 'roles', 'permisos', 'rol_permiso', 'usuarios', 'usuario_rol', 'recuperaciones_clave', 'parametros', 'numeraciones'],
        'Maestros compartidos' => ['clientes', 'cliente_contactos', 'cliente_direcciones', 'aerolineas', 'aeropuertos'],
        'Carga aerea' => ['/^aereo_/'],
        'Framework (tecnicas)' => ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'migrations'],
    ];

    /**
     * Lee information_schema y escribe el documento: tablas por modulo, relaciones, unicidades, CHECK
     * y columnas. No modifica la base.
     */
    public function handle(): int
    {
        $bd = DB::getDatabaseName();
        $tablas = collect(DB::select("SELECT TABLE_NAME AS t FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME", [$bd]))->pluck('t')->all();
        $columnas = DB::select('SELECT TABLE_NAME t, COLUMN_NAME c, COLUMN_TYPE tipo, IS_NULLABLE n, COLUMN_KEY k FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME, ORDINAL_POSITION', [$bd]);
        $fks = DB::select('SELECT TABLE_NAME t, COLUMN_NAME c, REFERENCED_TABLE_NAME r FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME, COLUMN_NAME', [$bd]);
        $triggers = DB::select('SELECT TRIGGER_NAME n, EVENT_OBJECT_TABLE t FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = ?', [$bd]);
        $checks = DB::select('SELECT TABLE_NAME t, CONSTRAINT_NAME n, CHECK_CLAUSE x FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? ORDER BY TABLE_NAME', [$bd]);
        $unicos = DB::select('SELECT TABLE_NAME t, INDEX_NAME i, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) cols FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND NON_UNIQUE = 0 AND INDEX_NAME <> \'PRIMARY\' GROUP BY TABLE_NAME, INDEX_NAME ORDER BY TABLE_NAME', [$bd]);

        $porTabla = fn ($filas) => collect($filas)->groupBy('t');
        $colPorTabla = $porTabla($columnas); $fkPorTabla = $porTabla($fks); $trgPorTabla = $porTabla($triggers); $chkPorTabla = $porTabla($checks); $uniPorTabla = $porTabla($unicos);

        $grupoDe = function (string $t): string {
            foreach (self::GRUPOS as $nombre => $lista) {
                foreach ($lista as $x) { if ($x[0] === '/' ? preg_match($x, $t) : $x === $t) { return $nombre; } }
            }

            return 'Otras';
        };

        $m = ['# Estructura de la base de datos (WMS MCL)', '', 'Generado por `php artisan wms:estructura-db` leyendo la base real (' . $bd . ', ' . now()->format('Y-m-d') . '). **No editar a mano.**', ''];
        $nFk = count($fks); $nTrg = count($triggers); $nChk = count($checks);
        $conEstado = $colPorTabla->filter(fn ($c) => $c->contains('c', 'estado_id'))->count();
        $m[] = "**{$this->n(count($tablas))} tablas · {$nFk} claves foráneas · {$nTrg} triggers · {$nChk} restricciones CHECK · {$conEstado} tablas con `estado_id`.**";
        $m[] = '';
        $m[] = 'Reglas que atraviesan todo el esquema: ninguna tabla de negocio permite `DELETE` (trigger `*_no_delete`); toda tabla con `estado_id` valida el cambio de estado contra `estado_transiciones` (trigger `*_transicion`); `auditoria_movimientos`, `historial_estados` y `correcciones` son además inmutables (no se actualizan). Los nombres están en español y en plural; la clave foránea es `<tabla_singular>_id`.';
        $m[] = '';

        $porGrupo = [];
        foreach ($tablas as $t) { $porGrupo[$grupoDe($t)][] = $t; }
        $orden = array_merge(array_keys(self::GRUPOS), ['Otras']);

        $m[] = '## 1. Tablas por módulo';
        foreach ($orden as $g) {
            if (empty($porGrupo[$g])) { continue; }
            $m[] = ''; $m[] = "### {$g}"; $m[] = '';
            $m[] = '| Tabla | Para qué sirve | Columnas | Filas | Relaciones (→ tabla) | Protecciones |'; $m[] = '|---|---|---:|---:|---|---|';
            foreach ($porGrupo[$g] as $t) {
                $filas = DB::table($t)->count();
                $rel = ($fkPorTabla[$t] ?? collect())->map(fn ($f) => "`{$f->c}` → {$f->r}")->implode('<br>') ?: '—';
                $prot = [];
                foreach ($trgPorTabla[$t] ?? [] as $x) { $prot[] = str_contains($x->n, 'no_delete') ? 'no-borrar' : (str_contains($x->n, 'transicion') ? 'transiciones' : 'inmutable'); }
                foreach ($chkPorTabla[$t] ?? [] as $x) { $prot[] = 'CHECK'; }
                $m[] = "| **{$t}** | " . (self::DESCRIPCION[$t] ?? '') . ' | ' . count($colPorTabla[$t] ?? []) . " | {$filas} | {$rel} | " . (implode(', ', array_unique($prot)) ?: '—') . ' |';
            }
        }

        $m[] = ''; $m[] = '## 2. Diagrama de relaciones'; $m[] = '';
        $m[] = 'Se omiten las flechas hacia `estados` (las tienen todas las tablas con `estado_id`) y hacia `usuarios` de las bitácoras, para que se lea.';
        $m[] = ''; $m[] = '```mermaid'; $m[] = 'erDiagram';
        foreach ($fks as $f) {
            if ($f->r === 'estados' || (in_array($f->t, ['auditoria_movimientos', 'historial_estados', 'correcciones', 'recuperaciones_clave']) && $f->r === 'usuarios')) { continue; }
            $m[] = "    {$f->r} ||--o{ {$f->t} : \"{$f->c}\"";
        }
        $m[] = '```';

        $m[] = ''; $m[] = '## 3. Todas las relaciones (clave foránea → tabla)'; $m[] = '';
        $m[] = '| Tabla | Columna | Apunta a |'; $m[] = '|---|---|---|';
        foreach ($fks as $f) { $m[] = "| {$f->t} | `{$f->c}` | {$f->r} |"; }

        $m[] = ''; $m[] = '## 4. Unicidades (reglas que la base hace cumplir)'; $m[] = '';
        $m[] = '| Tabla | Índice único | Columnas |'; $m[] = '|---|---|---|';
        foreach ($unicos as $u) { $m[] = "| {$u->t} | {$u->i} | {$u->cols} |"; }

        $m[] = ''; $m[] = '## 5. Restricciones CHECK (calidad de datos en la base)'; $m[] = '';
        $m[] = '| Tabla | Restricción | Condición |'; $m[] = '|---|---|---|';
        foreach ($checks as $c) { $m[] = "| {$c->t} | {$c->n} | `" . str_replace('|', '/', $c->x) . '` |'; }

        $m[] = ''; $m[] = '## 6. Columnas de cada tabla'; $m[] = '';
        foreach ($orden as $g) {
            foreach ($porGrupo[$g] ?? [] as $t) {
                if ($g === 'Framework (tecnicas)') { continue; }
                $m[] = "<details><summary><strong>{$t}</strong> — " . count($colPorTabla[$t]) . ' columnas</summary>'; $m[] = '';
                $m[] = '| Columna | Tipo | Nulo | Clave |'; $m[] = '|---|---|---|---|';
                foreach ($colPorTabla[$t] as $c) { $m[] = "| {$c->c} | {$c->tipo} | " . ($c->n === 'YES' ? 'sí' : 'no') . ' | ' . ($c->k ?: '') . ' |'; }
                $m[] = ''; $m[] = '</details>'; $m[] = '';
            }
        }

        File::put(base_path($this->option('salida')), implode("\n", $m) . "\n");
        $this->info(count($tablas) . " tablas, {$nFk} claves foraneas, {$nTrg} triggers, {$nChk} CHECK -> " . $this->option('salida'));

        return self::SUCCESS;
    }

    private function n(int $n): string
    {
        return (string) $n;
    }
}
