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
    }
}
