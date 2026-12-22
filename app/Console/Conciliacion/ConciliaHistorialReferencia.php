<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DEL HISTORIAL DE LA REFERENCIA (defecto #12: auditoria inconsistente). El `change_log` de los bookings de MCL tiene DOS formatos
 * (en/por/cambios y changed_en/changed_por/change_tipo/fields_changed): aqui se absorben los dos en el log unico y de solo-agregar de la
 * plataforma (`auditoria_movimientos`, evento `historial_referencia`), con la fecha y el autor ORIGINALES (el autor de la referencia va como
 * texto en los valores; esos usuarios no son usuarios de esta plataforma). Idempotente: cada fila lleva `bitacora:<id>` en el motivo.
 */
class ConciliaHistorialReferencia
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Pasa cada fila de la bitacora de bookings al log unico, en lotes. */
    public function ejecutar(): void
    {
        $hechas = DB::table('auditoria_movimientos')->where('evento', 'historial_referencia')->pluck('motivo')->flip()->all();
        $bookings = DB::table('aereo_bookings')->whereNotNull('origen_id')->pluck('id', 'origen_id')->all();
        $origenDe = DB::table('aereo_bookings_firebase')->pluck('id_origen', 'id')->all();
        $lote = [];
        $n = 0;
        foreach (DB::table('aereo_bookings_firebase_change_bitacora')->orderBy('id')->cursor() as $b) {
            $marca = 'Historial de la referencia (bitacora:' . $b->id . ')';
            if (isset($hechas[$marca])) {
                continue;
            }
            $formatoNuevo = $b->changed_en !== null;
            $lote[] = ['usuario_id' => null, 'evento' => 'historial_referencia', 'entidad' => 'aereo_bookings', 'entidad_id' => $bookings[$origenDe[$b->padre_id] ?? ''] ?? null,
                'valores_anteriores' => null,
                'valores_nuevos' => json_encode(['autor_referencia' => $formatoNuevo ? $b->changed_por : $b->por, 'tipo' => $b->change_tipo, 'cambios' => json_decode((string) ($formatoNuevo ? $b->fields_changed : $b->cambios), true) ?? ($formatoNuevo ? $b->fields_changed : $b->cambios)], JSON_UNESCAPED_UNICODE),
                'motivo' => $marca, 'direccion_ip' => null, 'agente_usuario' => null, 'ruta' => 'conciliar:referencia', 'created_at' => $formatoNuevo ? $b->changed_en : $b->en];
            if (count($lote) >= 500) {
                DB::table('auditoria_movimientos')->insert($lote);
                $n += count($lote);
                $lote = [];
            }
        }
        $lote && DB::table('auditoria_movimientos')->insert($lote);
        $this->ctx->contar('auditoria_movimientos', 'historial_referencia', $n + count($lote));
        $this->eventosDeAwb();
        $this->borradosDeLaReferencia();
    }

    /** Graba un lote de movimientos del historial (si tiene filas) y devuelve cuantos grabo. */
    private function grabar(array $lote): int
    {
        $lote && DB::table('auditoria_movimientos')->insert($lote);

        return count($lote);
    }

    /**
     * Eventos por AWB de Avianca (`av_awb_bitacoras`: do_created, pallet_tag_edited...). Se guarda el evento, el detalle, el AWB y el vuelo; el correo
     * de quien lo hizo NO se copia (dato personal de la referencia).
     */
    private function eventosDeAwb(): void
    {
        $hechas = DB::table('auditoria_movimientos')->where('evento', 'historial_referencia')->where('entidad', 'av_awb_bitacoras')->pluck('motivo')->flip()->all();
        $vuelos = DB::table('avi_vuelos')->whereNotNull('origen_id')->pluck('id', 'origen_id')->all();
        $lote = [];
        $n = 0;
        foreach (DB::table('av_awb_bitacoras')->orderBy('id')->cursor() as $b) {
            $marca = 'Historial de la referencia (av_awb:' . $b->id . ')';
            if (isset($hechas[$marca])) {
                continue;
            }
            $lote[] = ['usuario_id' => null, 'evento' => 'historial_referencia', 'entidad' => 'av_awb_bitacoras', 'entidad_id' => $vuelos[$b->vuelo_id_origen ?? ''] ?? null, 'valores_anteriores' => null,
                'valores_nuevos' => json_encode(['evento' => $b->event, 'detalle' => $b->detail, 'awb' => $b->awb_numero], JSON_UNESCAPED_UNICODE), 'motivo' => $marca, 'direccion_ip' => null, 'agente_usuario' => null,
                'ruta' => 'conciliar:referencia', 'created_at' => $b->timestamp ? substr(ltrim($b->timestamp, '"'), 0, 19) : now()];   // la referencia guardo alguna marca de tiempo con comillas de sobra
            if (count($lote) >= 500) {
                $n += $this->grabar($lote);
                $lote = [];
            }
        }
        $this->ctx->contar('auditoria_movimientos', 'historial_av_awb', $n + $this->grabar($lote));
    }

    /**
     * Borrados fisicos de la referencia (`mant_deletion_bitacora`): quedan como historial (que coleccion, que documento y cuando). El contenido del
     * documento borrado, el usuario y el correo NO se copian (pueden traer datos personales).
     */
    private function borradosDeLaReferencia(): void
    {
        $hechas = DB::table('auditoria_movimientos')->where('evento', 'historial_referencia')->where('entidad', 'mant_deletion_bitacora')->pluck('motivo')->flip()->all();
        $lote = [];
        $n = 0;
        foreach (DB::table('mant_deletion_bitacora')->orderBy('id')->cursor() as $b) {
            $marca = 'Historial de la referencia (borrado:' . $b->id . ')';
            if (isset($hechas[$marca])) {
                continue;
            }
            $lote[] = ['usuario_id' => null, 'evento' => 'historial_referencia', 'entidad' => 'mant_deletion_bitacora', 'entidad_id' => null, 'valores_anteriores' => null,
                'valores_nuevos' => json_encode(['coleccion' => $b->collection ?? $b->coleccion, 'documento' => $b->documento_id ?? $b->doc_id, 'motivo_referencia' => $b->motivo], JSON_UNESCAPED_UNICODE),
                'motivo' => $marca, 'direccion_ip' => null, 'agente_usuario' => null, 'ruta' => 'conciliar:referencia', 'created_at' => ($b->borrado_en_ts ?? $b->cuando) ? substr($b->borrado_en_ts ?? $b->cuando, 0, 19) : now()];
            if (count($lote) >= 500) {
                $n += $this->grabar($lote);
                $lote = [];
            }
        }
        $this->ctx->contar('auditoria_movimientos', 'historial_borrados', $n + $this->grabar($lote));
    }
}
