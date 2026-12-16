<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DEL SERVICIO K9: dias del plan (105) con sus franjas (241) y las facturas del proveedor (6) con sus lineas (230).
 * No se replican los mails enviados al proveedor, la configuracion ni el analisis con IA (quedan en la referencia hasta definir el modulo
 * de reclamos). Una franja con horas invalidas o un dia sin fecha quedan en pendientes.
 */
class ConciliaK9
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Plan y facturas. */
    public function ejecutar(): void
    {
        $this->plan();
        $this->facturas();
    }

    /** Dias y franjas. */
    private function plan(): void
    {
        $existentes = $this->ctx->mapaDe('aereo_k9_dias');
        $filas = [];
        foreach (DB::table('screening_k9_dias')->orderBy('id_origen')->get() as $d) {
            if (isset($existentes[$d->id_origen])) {
                continue;
            }
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d->id_origen)) {
                $this->ctx->pendiente('k9_dia', $d->id_origen, 'k9_dia_sin_fecha', 'El identificador del dia no es una fecha.');
                continue;
            }
            $filas[] = ['fecha' => $d->id_origen, 'nota' => $d->nota ? substr($d->nota, 0, 500) : null, 'historico' => (bool) $d->historico, 'estado_id' => $this->ctx->estado('k9_dia', 'activo'), 'origen_id' => $d->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('aereo_k9_dias', $filas, 300);

        $dias = $this->ctx->mapaDe('aereo_k9_dias');
        $yaB = DB::table('aereo_k9_bloques')->pluck('origen_id')->flip();
        $bloques = [];
        foreach (DB::table('screening_k9_dias_bloques as b')->join('screening_k9_dias as d', 'd.id', '=', 'b.padre_id')->get(['b.*', 'd.id_origen as dia']) as $b) {
            $clave = substr($b->dia . '|' . $b->origen_id, 0, 40);
            $diaId = $dias[$b->dia] ?? null;
            if (! $diaId || isset($yaB[$clave])) {
                continue;
            }
            if (! preg_match('/^\d{2}:\d{2}$/', (string) $b->ini) || ! preg_match('/^\d{2}:\d{2}$/', (string) $b->fin) || $b->fin <= $b->ini) {
                $this->ctx->pendiente('k9_bloque', $clave, 'k9_bloque_horas_invalidas', "Franja {$b->ini}-{$b->fin} invalida.");
                continue;
            }
            $yaB[$clave] = true;
            $bloques[] = ['dia_id' => $diaId, 'hora_inicio' => $b->ini . ':00', 'hora_fin' => $b->fin . ':00', 'tarifa' => $b->tarifa ? substr($b->tarifa, 0, 10) : null, 'autoriza' => $b->autoriza ?: null, 'motivo' => $b->motivo ? substr($b->motivo, 0, 1000) : null,
                'paga' => $b->paga ? substr($b->paga, 0, 20) : null, 'estado_id' => $this->ctx->estado('k9_bloque', 'activo'), 'origen_id' => $clave, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('aereo_k9_bloques', $bloques, 300);
    }

    /** Facturas del proveedor y sus lineas. */
    private function facturas(): void
    {
        $existentes = $this->ctx->mapaDe('aereo_k9_facturas');
        $filas = [];
        foreach (DB::table('screening_k9_facturas')->orderBy('id')->get() as $f) {
            if (isset($existentes[$f->id_origen])) {
                continue;
            }
            $filas[] = ['numero' => $f->numero ? substr($f->numero, 0, 40) : null, 'cliente' => $f->cliente ? substr($f->cliente, 0, 120) : null, 'fecha' => $f->fecha ?: null, 'periodo_desde' => $f->periodo_desde ?: null, 'periodo_hasta' => $f->periodo_hasta ?: null,
                'total' => $f->total, 'resultado_lectura' => $f->estado ? substr($f->estado, 0, 20) : null, 'archivo_nombre' => $f->archivo_nombre ? substr($f->archivo_nombre, 0, 160) : null,
                'estado_id' => $this->ctx->estado('k9_factura', $f->estado === 'anulada' ? 'anulada' : 'vigente'), 'origen_id' => $f->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('aereo_k9_facturas', $filas);

        $facturas = $this->ctx->mapaDe('aereo_k9_facturas');
        $yaL = DB::table('aereo_k9_factura_lineas')->pluck('origen_id')->flip();
        $lineas = [];
        foreach (DB::table('screening_k9_facturas_lineas as l')->join('screening_k9_facturas as f', 'f.id', '=', 'l.padre_id')->get(['l.*', 'f.id_origen as factura']) as $l) {
            $clave = substr($l->factura . '|' . $l->n, 0, 40);
            $id = $facturas[$l->factura] ?? null;
            if (! $id || isset($yaL[$clave])) {
                continue;
            }
            $yaL[$clave] = true;
            $lineas[] = ['factura_id' => $id, 'numero_linea' => (int) $l->n, 'fecha' => $l->fecha ?: null, 'tipo' => $l->tipo ? substr($l->tipo, 0, 10) : null, 'descripcion' => $l->descripcion ? substr($l->descripcion, 0, 255) : null,
                'cantidad_horas' => $l->cantidad, 'tarifa' => $l->tarifa, 'monto' => $l->monto, 'estado_id' => $this->ctx->estado('k9_factura_linea', 'vigente'), 'origen_id' => $clave, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('aereo_k9_factura_lineas', $lineas, 300);
    }
}
