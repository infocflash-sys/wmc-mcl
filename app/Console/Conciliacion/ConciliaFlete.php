<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DEL FLETE AEREO: tarifas por ruta (`fact_freight_tarifas`, 3), tarifas propias de cliente (`fact_freight_tarifa_excepciones`, 1),
 * pivotes por tipo de ULD (`uld_tipos.pivots_latam/avianca`) y tipo de aeronave de cada vuelo (`aereo_vuelos_firebase.aircraft_tipo`: CAO/PAX).
 * La tarifa vigente de la produccion es la que esta activa hoy; el historial de cambios queda en la referencia (`fact_freight_tarifa_historial`).
 */
class ConciliaFlete
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Tarifas, tarifas de cliente, pivotes y tipo de aeronave. */
    public function ejecutar(): void
    {
        $this->tarifas();
        $this->tarifasCliente();
        $this->periodos();
        $this->pivotes();
        $this->tipoAeronave();
    }

    /** Tarifas generales por ruta. */
    private function tarifas(): void
    {
        $ya = $this->ctx->mapaDe('aereo_flete_tarifas');
        $filas = [];
        foreach (DB::table('fact_freight_tarifas')->get() as $t) {
            $destino = DB::table('aeropuertos')->where('codigo_iata', $t->destino)->value('id');
            if (isset($ya[$t->id_origen])) {
                continue;
            }
            if (! $destino) {
                $this->ctx->pendiente('flete_tarifa', $t->id_origen, 'destino_sin_aeropuerto', "Destino {$t->destino} no existe en aeropuertos.");
                continue;
            }
            $filas[] = ['aerolinea_texto' => substr($t->aerolinea, 0, 60), 'destino_aeropuerto_id' => $destino, 'tipo_aeronave' => $t->vuelo_tipo, 'tipo_carga' => $t->cargo_tipo ?: 'Courier', 'tarifa_kg' => $t->tarifa_per_kg,
                'combustible_kg' => $t->combustible_recargo_per_kg ?? 0, 'all_in_kg' => $t->all_in_per_kg, 'premium_kg' => $t->premium_per_kg, 'minimo_awb' => $t->minimo_per_awb ?? 0,
                'estado_id' => $this->ctx->estado('flete_tarifa', $t->activo ? 'activa' : 'inactiva'), 'origen_id' => $t->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('aereo_flete_tarifas', $filas, 50);
    }

    /** Vigencias semanales (`fact_freight_tarifa_periods`): se conservan con su estado; todavia no se aplican al cobrar (regla sin confirmar). */
    private function periodos(): void
    {
        $ya = $this->ctx->mapaDe('aereo_flete_periodos');
        $tarifas = $this->ctx->mapaDe('aereo_flete_tarifas');
        $origenTarifa = DB::table('fact_freight_tarifas')->pluck('id_origen', 'id');
        $motivos = DB::table('fact_freight_tarifa_historial')->whereNotNull('periodo_id')->pluck('motivo', 'periodo_id');
        foreach (DB::table('fact_freight_tarifa_periods')->get() as $p) {
            $tarifa = $tarifas[$origenTarifa[$p->tarifa_id] ?? ''] ?? null;
            if (isset($ya[$p->id_origen])) {
                continue;
            }
            if (! $tarifa || ! $p->desde || ! $p->hasta) {
                $this->ctx->pendiente('flete_periodo', $p->id_origen, 'periodo_sin_tarifa', 'El periodo no tiene tarifa conciliada o le faltan fechas.');
                continue;
            }
            DB::table('aereo_flete_periodos')->insert(['flete_tarifa_id' => $tarifa, 'desde' => $p->desde, 'hasta' => $p->hasta, 'tarifa_kg' => $p->tarifa_per_kg ?? 0, 'combustible_kg' => $p->combustible_recargo_per_kg ?? 0,
                'all_in_kg' => $p->all_in_per_kg, 'ediciones' => (int) $p->ediciones, 'motivo' => isset($motivos[$p->id]) ? substr((string) $motivos[$p->id], 0, 255) : null,
                'estado_id' => $this->ctx->estado('flete_periodo', $p->anulada ? 'anulada' : 'vigente'), 'origen_id' => $p->id_origen, 'created_at' => now(), 'updated_at' => now()]);
            $this->ctx->contar('aereo_flete_periodos', 'creadas');
        }
    }

    /** Tarifas propias de cliente (excepciones). */
    private function tarifasCliente(): void
    {
        $ya = $this->ctx->mapaDe('aereo_flete_tarifas_cliente');
        $tarifas = $this->ctx->mapaDe('aereo_flete_tarifas');
        $clientes = $this->ctx->mapaDe('clientes');
        $origenTarifa = DB::table('fact_freight_tarifas')->pluck('id_origen', 'id');
        $filas = [];
        foreach (DB::table('fact_freight_tarifa_excepciones')->get() as $e) {
            $tarifa = $tarifas[$origenTarifa[$e->tarifa_id] ?? ''] ?? null;
            $cliente = DB::table('clientes')->whereRaw('lower(nombre) = ?', [mb_strtolower((string) $e->cliente_nombre)])->orderByRaw('origen_id is null')->value('id');
            if (isset($ya[$e->id_origen])) {
                continue;
            }
            if (! $tarifa || ! $cliente) {
                $this->ctx->pendiente('flete_tarifa_cliente', $e->id_origen, 'sin_tarifa_o_cliente', "Excepcion de {$e->cliente_nombre} sin tarifa o cliente conciliado.");
                continue;
            }
            $filas[] = ['flete_tarifa_id' => $tarifa, 'cliente_id' => $cliente, 'tarifa_kg' => $e->tarifa_per_kg, 'combustible_kg' => $e->combustible_recargo_per_kg ?? 0, 'all_in_kg' => $e->all_in_per_kg,
                'premium_kg' => $e->premium_per_kg, 'minimo_awb' => $e->minimo_per_awb ?? 0, 'estado_id' => $this->ctx->estado('flete_tarifa_cliente', $e->activo ? 'activa' : 'inactiva'),
                'origen_id' => $e->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('aereo_flete_tarifas_cliente', $filas, 50);
    }

    /** Pivotes de cada tipo de ULD (peso base para el flete), tomados de la referencia por id de origen. */
    private function pivotes(): void
    {
        $n = DB::update('update aereo_uld_tipos t join uld_tipos r on r.id_origen = t.origen_id set t.pivote_latam_kg = r.pivots_latam, t.pivote_avianca_kg = r.pivots_avianca where t.pivote_latam_kg is null and t.pivote_avianca_kg is null');
        $this->ctx->contar('aereo_uld_tipos', "pivotes_completados:{$n}");
    }

    /** Tipo de aeronave (CAO carguero / PAX pasajeros) de cada vuelo. */
    private function tipoAeronave(): void
    {
        $n = DB::update("update aereo_vuelos v join aereo_vuelos_firebase f on f.id_origen = v.origen_id set v.tipo_aeronave = upper(f.aircraft_tipo) where v.tipo_aeronave is null and f.aircraft_tipo in ('CAO', 'PAX', 'cao', 'pax')");
        $this->ctx->contar('aereo_vuelos', "tipo_aeronave_completado:{$n}");
    }
}
