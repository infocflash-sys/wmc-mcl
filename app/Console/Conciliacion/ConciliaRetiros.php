<?php

namespace App\Console\Conciliacion;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE RETIROS: pasa `aereo_retiro_ordenes` (226 ordenes PU) y `aereo_retiro_ordenes_lineas` (814) a `aereo_retiros`
 * y `aereo_retiro_lineas`. Conserva el numero PU original (y deja la numeracion `retiro` por encima del mayor para que las
 * ordenes nuevas no choquen). Los datos del chofer (nombre, PIN, cola GPS) no se copian por la regla de datos personales.
 * El cliente de cada linea se enlaza por nombre exacto (sin distinguir mayusculas); si no coincide queda solo el texto.
 */
class ConciliaRetiros
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Fecha-hora de la referencia en UTC (la de la orden viene como texto sin zona: hora de Miami) o null. */
    private function programada(?string $texto): ?string
    {
        return Normaliza::fechaUtc($texto);
    }

    /** Crea las ordenes y sus lineas que aun no estan (por `origen_id`), y reubica la numeracion. */
    public function ejecutar(): void
    {
        $existentes = $this->ctx->mapaDe('aereo_retiros');
        $filas = [];
        foreach (DB::table('aereo_retiro_ordenes')->orderBy('id')->get() as $o) {
            if (isset($existentes[$o->id_origen])) {
                $this->ctx->contar('aereo_retiros', 'ya_existian');
                continue;
            }
            if (blank($o->pu_numero)) {
                $this->ctx->pendiente('retiro', $o->id_origen, 'retiro_sin_numero', 'La orden de la referencia no trae numero PU: solo queda en la replica.');
                continue;
            }
            $filas[] = [
                'numero' => $o->pu_numero, 'empresa_transporte' => $o->trucking_empresa ?: null, 'agente_mcl' => $o->mcl_agente ? trim($o->mcl_agente) : null,
                'ubicacion_retiro' => $o->retiro_location ?: null, 'ubicacion_entrega' => $o->drop_off_location ?: null,
                'retiro_programado_en' => $this->programada($o->retiro_fecha_hora), 'notas' => $o->notas ?: null,
                'estado_id' => $this->ctx->estado('retiro', $o->estado === 'complete' ? 'completo' : 'borrador'), 'origen_id' => $o->id_origen,
                'created_at' => $o->fecha ? Carbon::parse($o->fecha) : now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('aereo_retiros', $filas, 300);
        $this->lineas();
        $this->reubicarNumeracion();
    }

    /** Crea las lineas de las ordenes ya conciliadas (clave de origen: id de la orden + posicion). */
    private function lineas(): void
    {
        $ordenes = $this->ctx->mapaDe('aereo_retiros');
        $origenDeOrden = DB::table('aereo_retiro_ordenes')->pluck('id_origen', 'id')->all();
        $clientes = DB::table('clientes')->pluck('id', DB::raw('LOWER(nombre)'))->all();
        $existentes = DB::table('aereo_retiro_lineas')->whereNotNull('origen_id')->pluck('origen_id')->flip()->all();
        $posicion = [];
        $filas = [];
        foreach (DB::table('aereo_retiro_ordenes_lineas')->orderBy('id')->get() as $l) {
            $origenOrden = $origenDeOrden[$l->padre_id] ?? null;
            $retiroId = $origenOrden ? ($ordenes[$origenOrden] ?? null) : null;
            if ($retiroId === null) {
                $this->ctx->pendiente('retiro_linea', null, 'linea_sin_orden', "Linea {$l->awb}: su orden no se concilio.");
                continue;
            }
            $origen = $origenOrden . ':' . (($posicion[$origenOrden] = ($posicion[$origenOrden] ?? 0) + 1));
            if (isset($existentes[$origen])) {
                $this->ctx->contar('aereo_retiro_lineas', 'ya_existian');
                continue;
            }
            $filas[] = [
                'retiro_id' => $retiroId, 'cliente_id' => $clientes[strtolower(trim((string) $l->cliente))] ?? null, 'cliente_texto' => $l->cliente ?: null,
                'awb' => $l->awb ?: null, 'awb_normalizado' => Normaliza::awb($l->awb), 'pmc' => $l->pmc ?: null, 'piezas' => max(0, (int) $l->piezas),
                'peso_kg' => round(max(0, (float) $l->peso), 3), 'aerolinea_texto' => $l->aerolinea ?: null, 'recogido_por' => $l->picked_up_por ?: null,
                'entregado_por' => $l->delivered_por ?: null, 'orden_trabajo' => $l->work_orden ?: null,
                'estado_id' => $this->ctx->estado('retiro_linea', 'vigente'), 'origen_id' => $origen, 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('aereo_retiro_lineas', $filas, 500);
    }

    /** Deja la numeracion `retiro` por encima del mayor PU importado (las ordenes nuevas no chocan con las historicas). */
    private function reubicarNumeracion(): void
    {
        $mayor = (int) DB::table('aereo_retiros')->selectRaw("MAX(CAST(REGEXP_REPLACE(numero, '[^0-9]', '') AS UNSIGNED)) AS m")->value('m');
        DB::table('numeraciones')->where('codigo', 'retiro')->where('siguiente_numero', '<=', $mayor)->update(['siguiente_numero' => $mayor + 1]);
    }
}
