<?php

namespace App\Console\Conciliacion;

use App\Modulos\Maestros\Modelos\EmpresaTransporte;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE DESPACHOS EN CONTENEDOR: pasa `almacen_despachos` (103) a `alm_despachos`, enlaza cada uno con sus recibos
 * (listas wr_ids / wr_numbers -> tabla `alm_despacho_recibos`) y trae las piezas cargadas (`almacen_despacho_loaded_piezas`).
 * NO se copian datos del chofer (nombre, licencia), la patente del camion ni las fotos: son datos personales fuera de alcance.
 * El estado del recibo ya lo trajo la conciliacion de recibos; aqui solo se crea el vinculo.
 */
class ConciliaAlmacenDespachos
{
    private const TAMANOS = ['20', '40', '40HC', 'LCL'];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Cabeceras, vinculos con recibos y piezas cargadas. */
    public function ejecutar(): void
    {
        $this->despachos();
        $this->vinculos();
        $this->piezas();
    }

    /** Cabeceras de despacho. */
    private function despachos(): void
    {
        $existentes = $this->ctx->mapaDe('alm_despachos');
        $bookings = DB::table('alm_despachos')->pluck('id', 'booking_numero');
        $filas = [];
        foreach (DB::table('almacen_despachos')->orderBy('id')->get() as $r) {
            if (isset($existentes[$r->id_origen])) {
                $this->ctx->contar('alm_despachos', 'ya_existian');
                continue;
            }
            $booking = trim((string) $r->booking_numero);
            if ($booking === '' || isset($bookings[$booking])) {
                $this->ctx->pendiente('alm_despacho', $r->id_origen, 'booking_repetido_o_vacio', "Booking {$booking} repetido o vacio.");
                continue;
            }
            $bookings[$booking] = true;
            $salio = $r->estado === 'gate_out';
            $filas[] = [
                'booking_numero' => substr($booking, 0, 40), 'contenedor_tamano' => in_array($r->contenedor_tamano, self::TAMANOS, true) ? $r->contenedor_tamano : null,
                'naviera' => $r->naviera ? substr($r->naviera, 0, 60) : null, 'empresa_transporte_id' => EmpresaTransporte::buscarOCrear($r->transport_empresa)?->id,
                'programado_en' => Normaliza::fechaUtc($r->scheduled_en), 'tipo_carga_manipulacion' => $r->loading_tipo ? substr($r->loading_tipo, 0, 20) : null,
                'drayage' => (bool) $r->drayage, 'mercancia_peligrosa' => (bool) $r->hazmat, 'carga_parcial' => (bool) $r->partial_load,
                'total_cantidad' => max(0, (int) $r->total_cantidad), 'total_cbm' => $r->total_cbm ?? 0, 'total_peso_kg' => $r->total_kg ?? 0,
                'contenedor_numero' => $r->contenedor_numero ? substr($r->contenedor_numero, 0, 30) : null, 'sello_numero' => $r->seal_numero ? substr($r->seal_numero, 0, 40) : null,
                'bol_numero' => $r->bol_numero ? substr($r->bol_numero, 0, 40) : null, 'salida_en' => Normaliza::fechaUtc($r->gate_out_en),
                'facturacion' => $r->facturacion_estado ? substr($r->facturacion_estado, 0, 12) : null,
                'estado_id' => $this->ctx->estado('alm_despacho', $salio ? 'salido' : 'reservado'), 'origen_id' => $r->id_origen, 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('alm_despachos', $filas, 200);
    }

    /** Vinculo despacho-recibo: primero por id de origen y, si falla, por numero de WR. */
    private function vinculos(): void
    {
        $despachos = $this->ctx->mapaDe('alm_despachos');
        $porOrigen = $this->ctx->mapaDe('alm_recibos');
        $porNumero = DB::table('alm_recibos')->pluck('id', 'numero');
        $ya = DB::table('alm_despacho_recibos')->get(['despacho_id', 'recibo_id'])->mapWithKeys(fn ($v) => ["{$v->despacho_id}-{$v->recibo_id}" => true]);
        $filas = [];
        foreach (DB::table('almacen_despachos')->orderBy('id')->get(['id_origen', 'wr_ids', 'wr_numbers']) as $r) {
            $d = $despachos[$r->id_origen] ?? null;
            if (! $d) {
                continue;
            }
            $ids = (array) json_decode((string) $r->wr_ids, true);
            $nums = (array) json_decode((string) $r->wr_numbers, true);
            foreach ($ids as $i => $origen) {
                $rid = $porOrigen[$origen] ?? ($porNumero[$nums[$i] ?? ''] ?? null);
                if (! $rid) {
                    $this->ctx->pendiente('alm_despacho_recibo', $r->id_origen, 'wr_no_encontrado', 'WR ' . ($nums[$i] ?? $origen) . ' no esta en recibos.');
                    continue;
                }
                if (isset($ya["{$d}-{$rid}"])) {
                    continue;
                }
                $ya["{$d}-{$rid}"] = true;
                $filas[] = ['despacho_id' => $d, 'recibo_id' => $rid, 'estado_id' => $this->ctx->estado('alm_despacho_recibo', 'activo'), 'created_at' => now(), 'updated_at' => now()];
            }
        }
        $this->ctx->insertar('alm_despacho_recibos', $filas, 500);
    }

    /** Piezas cargadas en el contenedor. */
    private function piezas(): void
    {
        // En el volcado las piezas apuntan al id numerico de la replica, no al de origen: se traduce por la tabla replica.
        $despachos = $this->ctx->mapaDe("alm_despachos");
        $repDesp = DB::table("almacen_despachos")->pluck("id_origen", "id");
        $porNumero = DB::table('alm_recibos')->pluck('id', 'numero');
        $ya = DB::table('alm_despacho_piezas')->pluck('origen_id')->flip();
        $filas = [];
        foreach (DB::table('almacen_despacho_loaded_piezas')->orderBy('id')->get() as $p) {
            if (isset($ya[$p->id_origen])) {
                continue;
            }
            $d = $despachos[$repDesp[$p->despacho_id] ?? ""] ?? null;
            $rid = $porNumero[$p->wr_numero] ?? null;
            if (! $d || ! $rid) {
                $this->ctx->pendiente('alm_despacho_pieza', $p->id_origen, 'pieza_sin_despacho_o_recibo', 'Pieza cargada sin despacho o recibo conciliado.');
                continue;
            }
            $filas[] = ['despacho_id' => $d, 'recibo_id' => $rid, 'pieza_numero' => $p->pieza_numero ? substr($p->pieza_numero, 0, 60) : null, 'po_numero' => $p->po_numero ? substr($p->po_numero, 0, 80) : null,
                'cargada_en' => Normaliza::fechaUtc($p->loaded_en), 'estado_id' => $this->ctx->estado('alm_despacho_pieza', 'cargada'), 'origen_id' => $p->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_despacho_piezas', $filas, 500);
    }
}
