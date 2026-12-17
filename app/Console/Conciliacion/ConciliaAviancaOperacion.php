<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE AVIANCA, OPERACION: vuelos de handling (194), guias (2.024), etiquetas de pallet (2.524) y sus lineas (5.042).
 * Se leen las tablas del volcado `av_*`. No se copian: telefonos del embarcador, archivos/URLs de Storage, campos del lector de PDF (ai_*)
 * ni los datos de screening (pertenecen al modulo de screening). Estados de la referencia: booked/in_progress -> abierto; dispatched -> despachado.
 */
class ConciliaAviancaOperacion
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Vuelos, guias, etiquetas y lineas, en ese orden (cada una necesita la anterior). */
    public function ejecutar(): void
    {
        $this->vuelos();
        $this->guias();
        $this->etiquetas();
        $this->lineas();
    }

    /** Un vuelo por vuelo de la referencia; enlaza con el vuelo del circuito aereo comun cuando nacio alli. */
    private function vuelos(): void
    {
        $existentes = $this->ctx->mapaDe('avi_vuelos');
        $aereos = $this->ctx->mapaDe('aereo_vuelos');
        $filas = [];
        foreach (DB::table('av_vuelos')->orderBy('id')->get() as $v) {
            if (isset($existentes[$v->id_origen])) {
                $this->ctx->contar('avi_vuelos', 'ya_existian');
                continue;
            }
            $estado = $v->estado === 'dispatched' ? 'despachado' : 'abierto';
            $filas[] = ['numero_vuelo' => $v->vuelo_numero, 'salida_en' => $v->etd ? mb_substr($v->etd, 0, 19) : null, 'origen' => $v->origen ?: 'MIA', 'destino' => $v->destino,
                'mercancia_peligrosa' => (bool) $v->has_mercancia_peligrosa, 'baterias_litio' => (bool) $v->has_baterias_litio, 'aereo_vuelo_id' => $aereos[$v->af_vuelo_id_origen] ?? null,
                'estado_id' => $this->ctx->estado('avi_vuelo', $estado), 'origen_id' => $v->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('avi_vuelos', $filas, 200);
    }

    /** Una guia por AWB de cada vuelo. Las movidas conservan el vuelo del que vinieron. */
    private function guias(): void
    {
        $existentes = $this->ctx->mapaDe('avi_guias');
        $vuelos = DB::table('avi_vuelos')->whereNotNull('origen_id')->pluck('id', 'origen_id');
        $idOrigenDeVuelo = DB::table('av_vuelos')->pluck('id_origen', 'id');
        $filas = [];
        foreach (DB::table('av_vuelo_awbs')->orderBy('id')->get() as $a) {
            if (isset($existentes[$a->id_origen])) {
                $this->ctx->contar('avi_guias', 'ya_existian');
                continue;
            }
            $vuelo = $vuelos[$idOrigenDeVuelo[$a->vuelo_id] ?? ''] ?? null;
            if (! $vuelo) {
                $this->ctx->pendiente('avi_guia', $a->id_origen, 'vuelo_no_encontrado', "AWB {$a->awb_numero} sin vuelo conciliado.");
                continue;
            }
            $desde = $a->moved_desde_vuelo_id ? ($vuelos[$idOrigenDeVuelo[$a->moved_desde_vuelo_id] ?? ''] ?? null) : null;
            $filas[] = ['vuelo_id' => $vuelo, 'awb_numero' => $a->awb_numero, 'piezas' => $a->piezas, 'peso_bruto_kg' => $a->gross_peso_kg, 'peso_cobrable_kg' => $a->chw_kg,
                'agente' => $a->agente_nombre ? mb_substr($a->agente_nombre, 0, 120) : null, 'consignatario' => $a->consignatario_nombre ? mb_substr($a->consignatario_nombre, 0, 120) : null,
                'embarcador' => $a->embarcador_nombre ? mb_substr($a->embarcador_nombre, 0, 120) : null, 'mercancia_peligrosa' => (bool) $a->mercancia_peligrosa,
                'baterias_litio' => (bool) $a->baterias_litio, 'facturable' => $a->billable === null ? true : (bool) $a->billable,
                'kg_facturable_manual' => $a->whr_excepcion, 'movida_desde_vuelo_id' => $desde, 'estado_id' => $this->ctx->estado('avi_guia', 'activa'),
                'origen_id' => $a->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('avi_guias', $filas, 300);
    }

    /** Una etiqueta por etiqueta de la referencia; la repetida por mala lectura queda "duplicado" y no suma peso. */
    private function etiquetas(): void
    {
        $existentes = $this->ctx->mapaDe('avi_pallet_tags');
        $vuelos = DB::table('avi_vuelos')->whereNotNull('origen_id')->pluck('id', 'origen_id');
        $idOrigenDeVuelo = DB::table('av_vuelos')->pluck('id_origen', 'id');
        $filas = [];
        foreach (DB::table('av_pallet_tags')->orderBy('id')->get() as $t) {
            if (isset($existentes[$t->id_origen])) {
                $this->ctx->contar('avi_pallet_tags', 'ya_existian');
                continue;
            }
            $vuelo = $vuelos[$idOrigenDeVuelo[$t->vuelo_id] ?? ''] ?? null;
            if (! $vuelo) {
                $this->ctx->pendiente('avi_pallet_tag', $t->id_origen, 'vuelo_no_encontrado', "Etiqueta {$t->pallet_numero} sin vuelo conciliado.");
                continue;
            }
            $filas[] = ['vuelo_id' => $vuelo, 'pallet_numero' => $t->pallet_numero, 'destino' => $t->destino ? mb_substr($t->destino, 0, 5) : null, 'fecha' => $t->fecha ? mb_substr($t->fecha, 0, 10) : null,
                'piezas_total' => (int) $t->total_piezas, 'peso_total_kg' => (float) $t->total_peso_kg, 'nota' => $t->duplicado_nota ? mb_substr($t->duplicado_nota, 0, 255) : null,
                'estado_id' => $this->ctx->estado('avi_pallet_tag', $t->duplicate_of_id ? 'duplicado' : 'activo'), 'origen_id' => $t->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('avi_pallet_tags', $filas, 300);
        // El enlace de la etiqueta repetida con la original se completa despues de cargar todas.
        $mapa = $this->ctx->mapaDe('avi_pallet_tags');
        $origenDe = DB::table('av_pallet_tags')->pluck('id_origen', 'id');
        foreach (DB::table('av_pallet_tags')->whereNotNull('duplicate_of_id')->get(['id_origen', 'duplicate_of_id']) as $d) {
            DB::table('avi_pallet_tags')->where('origen_id', $d->id_origen)->whereNull('duplicado_de_id')->update(['duplicado_de_id' => $mapa[$origenDe[$d->duplicate_of_id] ?? ''] ?? null]);
        }
    }

    /** Lineas (guia, piezas, peso) de cada etiqueta. Clave: etiqueta de origen + numero de linea. */
    private function lineas(): void
    {
        $existentes = $this->ctx->mapaDe('avi_pallet_tag_lineas');
        $tags = $this->ctx->mapaDe('avi_pallet_tags');
        $origenDe = DB::table('av_pallet_tags')->pluck('id_origen', 'id');
        $filas = [];
        foreach (DB::table('av_pallet_tags_lineas')->orderBy('id')->get() as $l) {
            $clave = $l->padre_id . '-' . $l->id;
            if (isset($existentes[$clave])) {
                $this->ctx->contar('avi_pallet_tag_lineas', 'ya_existian');
                continue;
            }
            $tag = $tags[$origenDe[$l->padre_id] ?? ''] ?? null;
            if (! $tag) {
                $this->ctx->pendiente('avi_pallet_linea', $clave, 'etiqueta_no_encontrada', "Linea {$l->awb_numero} sin etiqueta conciliada.");
                continue;
            }
            $filas[] = ['pallet_tag_id' => $tag, 'awb_numero' => mb_substr((string) $l->awb_numero, 0, 20), 'piezas' => (int) $l->piezas, 'peso_kg' => (float) $l->peso_kg,
                'observacion' => (($l->remark ?: '') . ($l->corregido ? ' [Corregida: ' . $l->corregido . ']' : '')) ? mb_substr(trim(($l->remark ?: '') . ($l->corregido ? ' [Corregida: ' . $l->corregido . ']' : '')), 0, 160) : null, 'estado_id' => $this->ctx->estado('avi_pallet_linea', 'vigente'),
                'origen_id' => $clave, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('avi_pallet_tag_lineas', $filas, 500);
    }
}
