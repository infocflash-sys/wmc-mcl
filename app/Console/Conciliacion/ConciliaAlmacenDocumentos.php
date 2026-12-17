<?php

namespace App\Console\Conciliacion;

use App\Modulos\Maestros\Modelos\Cliente;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DEL CHECKLIST DOCUMENTAL DE ALMACEN: `almacen_inventory_documentos` (597) y sus archivados (213) pasan a `alm_documentos`
 * (los archivados con estado archivado), con sus siete controles (check_* -> pendiente/presente/no aplica), archivos (solo nombre y ruta
 * del almacenamiento; NO se descargan ni se copian las URL firmadas), comentarios (los marcados como borrados pasan a quitados) y el
 * historial (`almacen_inventory_doc_bitacoras`, 3.340). El WR se enlaza por numero con `alm_recibos`.
 */
class ConciliaAlmacenDocumentos
{
    private const CHECKS = ['inv' => 'check_inv', 'pl' => 'check_pl', '7512' => 'check_7512', 'co' => 'check_co', 'dreb' => 'check_dreb', 'mc' => 'check_mc', 'sli' => 'check_sli'];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Documentos vivos y archivados, controles, archivos, comentarios e historial. */
    public function ejecutar(): void
    {
        $this->documentos('almacen_inventory_documentos', false);
        $this->documentos('almacen_inventory_documentos_archive', true);
        $this->controles();
        $this->hijos('archivos', 'almacen_inventory_documentos_archivos', 'almacen_inventory_documentos_archive_archivos');
        $this->hijos('comentarios', 'almacen_inventory_documentos_comentarios', 'almacen_inventory_documentos_archive_comentarios');
        $this->historial();
    }

    /** Cabeceras de una de las dos tablas de origen. */
    private function documentos(string $origen, bool $archivado): void
    {
        $existentes = $this->ctx->mapaDe('alm_documentos');
        $recibos = DB::table('alm_recibos')->pluck('id', 'numero');
        $clientes = [];
        $filas = [];
        foreach (DB::table($origen)->orderBy('id')->get() as $r) {
            $clave = ($archivado ? 'ar-' : '') . $r->id_origen;
            if (isset($existentes[$clave])) {
                $this->ctx->contar('alm_documentos', 'ya_existian');
                continue;
            }
            $nombre = trim((string) $r->cliente_nombre);
            if ($nombre === '') {
                $this->ctx->pendiente('alm_documento', $clave, 'documento_sin_cliente', "Checklist {$r->wr_numero} sin cliente.");
                continue;
            }
            $clientes[$nombre] ??= $this->cliente($nombre);
            $filas[] = [
                'cliente_id' => $clientes[$nombre], 'recibo_id' => $recibos[$r->wr_numero] ?? null, 'wr_numero' => $r->wr_numero ? substr($r->wr_numero, 0, 30) : null, 'po_numero' => $r->po_numero ? substr($r->po_numero, 0, 80) : null,
                'proveedor' => $r->proveedor ? substr($r->proveedor, 0, 160) : null, 'pais' => $r->country ? substr($r->country, 0, 40) : null, 'tipo_carga' => $r->cargo_tipo ? substr($r->cargo_tipo, 0, 4) : null,
                'tarifario' => $r->tarifario ? substr($r->tarifario, 0, 60) : null, 'tarifario_bloqueado' => (bool) $r->tarifario_locked, 'br' => $r->br ? substr($r->br, 0, 60) : null, 'br_bloqueado' => (bool) $r->br_locked,
                'total_piezas' => $r->total_piezas === null ? null : max(0, (int) $r->total_piezas), 'total_cbm' => $r->total_cbm, 'total_peso_kg' => $r->total_kg,
                'ultimo_modificado_por' => $r->ultimo_modificado_por ? substr($r->ultimo_modificado_por, 0, 120) : null, 'ultimo_modificado_en' => $this->fecha($r->ultimo_modificado_en),
                'archivado_en' => $archivado ? $this->fecha($r->archived_en) : null, 'motivo_archivo' => $archivado && $r->archived_motivo ? substr($r->archived_motivo, 0, 255) : null,
                'estado_id' => $this->ctx->estado('alm_documento', $archivado ? 'archivado' : 'activo'), 'origen_id' => substr($clave, 0, 40), 'created_at' => Normaliza::fechaUtc($r->creado_en) ?? now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('alm_documentos', $filas, 300);
    }

    /** Fecha que en el volcado viene a veces como texto JSON entre comillas ("2026-07-20T18:03:23.146Z"). */
    private function fecha(?string $v): ?string
    {
        return Normaliza::fechaUtc($v === null ? null : trim($v, '"'));
    }

    /** Cliente por nombre; se crea si falta. */
    private function cliente(string $nombre): int
    {
        $c = Cliente::withoutGlobalScopes()->whereRaw('lower(nombre) = ?', [mb_strtolower($nombre)])->first();
        if ($c) {
            return $c->id;
        }
        $base = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $nombre), 0, 14)) ?: 'CLI';
        $codigo = $base;
        for ($i = 2; Cliente::withoutGlobalScopes()->where('codigo', $codigo)->exists(); $i++) {
            $codigo = $base . $i;
        }
        $this->ctx->contar('clientes', 'creados_desde_documentos');

        return Cliente::create(['codigo' => $codigo, 'nombre' => substr($nombre, 0, 160), 'estado_id' => $this->ctx->estado('cliente', 'activo')])->id;
    }

    /** Siete controles por documento: check = presente, na = no aplica, vacio = pendiente. */
    private function controles(): void
    {
        $tipos = DB::table('alm_documento_tipos')->pluck('id', 'codigo');
        $ya = DB::table('alm_documento_controles')->get(['documento_id', 'tipo_id'])->mapWithKeys(fn ($v) => ["{$v->documento_id}-{$v->tipo_id}" => true]);
        $mapa = $this->ctx->mapaDe('alm_documentos');
        $filas = [];
        foreach (['almacen_inventory_documentos' => '', 'almacen_inventory_documentos_archive' => 'ar-'] as $tabla => $pref) {
            foreach (DB::table($tabla)->get() as $r) {
                $d = $mapa[$pref . $r->id_origen] ?? null;
                foreach ($d ? self::CHECKS : [] as $codigo => $col) {
                    if (isset($ya["{$d}-{$tipos[$codigo]}"])) {
                        continue;
                    }
                    $est = $r->$col === 'check' ? 'presente' : ($r->$col === 'na' ? 'no_aplica' : 'pendiente');
                    $filas[] = ['documento_id' => $d, 'tipo_id' => $tipos[$codigo], 'estado_id' => $this->ctx->estado('alm_documento_control', $est), 'created_at' => now(), 'updated_at' => now()];
                }
            }
        }
        $this->ctx->insertar('alm_documento_controles', $filas, 1000);
    }

    /** Archivos o comentarios de las dos tablas de origen; el padre se traduce por el id numerico de la replica. */
    private function hijos(string $que, string $vivos, string $archivo): void
    {
        $tabla = 'alm_documento_' . $que;
        $mapa = $this->ctx->mapaDe('alm_documentos');
        $ya = DB::table($tabla)->pluck('origen_id')->flip();
        $filas = [];
        foreach ([[$vivos, 'almacen_inventory_documentos', ''], [$archivo, 'almacen_inventory_documentos_archive', 'ar-']] as [$origen, $padres, $pref]) {
            $padreOrigen = DB::table($padres)->pluck('id_origen', 'id');
            foreach (DB::table($origen)->orderBy('id')->get() as $r) {
                $clave = substr($pref . $r->origen_id, 0, 60);
                $d = $mapa[$pref . ($padreOrigen[$r->padre_id] ?? '')] ?? null;
                if (isset($ya[$clave])) {
                    continue;
                }
                if (! $d) {
                    $this->ctx->pendiente('alm_documento_' . $que, $clave, 'sin_documento_padre', 'Sin checklist padre conciliado.');
                    continue;
                }
                $ya[$clave] = true;
                $filas[] = $que === 'archivos'
                    ? ['documento_id' => $d, 'nombre' => substr((string) ($r->nombre_archivo ?: 'sin nombre'), 0, 200), 'ruta' => $r->almacenaje_path ? substr($r->almacenaje_path, 0, 400) : null, 'subido_por' => $r->subido_por ? substr($r->subido_por, 0, 120) : null,
                        'subido_en' => $this->fecha($r->subido_en), 'estado_id' => $this->ctx->estado('alm_documento_archivo', 'activo'), 'origen_id' => $clave, 'created_at' => now(), 'updated_at' => now()]
                    : ['documento_id' => $d, 'texto' => substr((string) $r->texto, 0, 1000), 'autor' => $r->usuario_nombre ? substr($r->usuario_nombre, 0, 120) : null, 'comentado_en' => $this->fecha($r->creado_en),
                        'estado_id' => $this->ctx->estado('alm_documento_comentario', $r->borrado ? 'quitado' : 'activo'), 'motivo_quitado' => $r->borrado ? 'Borrado en la plataforma de referencia' : null, 'origen_id' => $clave, 'created_at' => now(), 'updated_at' => now()];
            }
        }
        $this->ctx->insertar($tabla, $filas, 500);
    }

    /** Historial: se enlaza al checklist vivo por WR y PO cuando coinciden. */
    private function historial(): void
    {
        $docs = DB::table('alm_documentos')->where('origen_id', 'not like', 'ar-%')->get(['id', 'wr_numero', 'po_numero'])->mapWithKeys(fn ($d) => [$d->wr_numero . '|' . $d->po_numero => $d->id]);
        $ya = DB::table('alm_documento_historial')->pluck('origen_id')->flip();
        $filas = [];
        foreach (DB::table('almacen_inventory_doc_bitacoras')->orderBy('id')->get() as $b) {
            if (isset($ya[$b->id_origen])) {
                continue;
            }
            $detalle = $b->details ?: $b->detail;
            $filas[] = ['documento_id' => $docs[$b->wr_numero . '|' . $b->po_numero] ?? null, 'wr_numero' => $b->wr_numero ? substr($b->wr_numero, 0, 30) : null, 'po_numero' => $b->po_numero ? substr($b->po_numero, 0, 80) : null,
                'accion' => substr((string) ($b->action ?: 'sin_accion'), 0, 40), 'detalle' => $detalle, 'usuario' => $b->usuario_correo ? substr($b->usuario_correo, 0, 120) : null, 'ocurrio_en' => Normaliza::fechaUtc($b->timestamp),
                'estado_id' => $this->ctx->estado('alm_documento_historial', 'registrado'), 'origen_id' => substr($b->id_origen, 0, 40), 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_documento_historial', $filas, 500);
    }
}
