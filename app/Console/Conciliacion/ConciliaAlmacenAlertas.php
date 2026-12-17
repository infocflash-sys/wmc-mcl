<?php

namespace App\Console\Conciliacion;

use App\Modulos\Maestros\Modelos\Cliente;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE ALERTAS DE ALMACENAJE: reglas (la general documentada de la referencia y las de cada cliente), las 109 alertas
 * enviadas (una por recibo; solo se guarda cuantos destinatarios hubo, no sus correos) y las 3 corridas.
 * La regla general sale de la configuracion de la referencia (tramos bond 5 / local 12, hora 8, zona America/New_York, habilitada).
 */
class ConciliaAlmacenAlertas
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Reglas, alertas y corridas. */
    public function ejecutar(): void
    {
        $this->reglas();
        $this->alertas();
        $this->corridas();
    }

    /** Regla general y reglas por cliente (solo las que tienen algun dato). */
    private function reglas(): void
    {
        $existentes = $this->ctx->mapaDe('alm_alerta_reglas');
        $filas = [];
        if (! isset($existentes['general'])) {
            $filas[] = ['cliente_id' => null, 'dias_bond' => '5', 'dias_loc' => '12', 'habilitada' => true, 'hora_envio' => 8, 'zona_horaria' => 'America/New_York', 'modo_prueba' => false,
                'estado_id' => $this->ctx->estado('alm_alerta_regla', 'activa'), 'origen_id' => 'general', 'created_at' => now(), 'updated_at' => now()];
        }
        foreach (DB::table('almacen_clientes')->orderBy('id')->get() as $r) {
            $bond = implode(',', (array) json_decode((string) $r->almacenaje_alerta_dias_bond, true));
            $loc = implode(',', (array) json_decode((string) $r->almacenaje_alerta_dias_loc, true));
            if (isset($existentes[$r->id_origen]) || ($bond === '' && $loc === '' && $r->almacenaje_alerta_habilitado === null)) {
                continue;
            }
            $cliente = Cliente::where('nombre', $r->nombre)->orderByRaw('origen_id is null')->first();
            if (! $cliente) {
                $this->ctx->pendiente('alm_alerta_regla', $r->id_origen, 'cliente_no_encontrado', "Cliente {$r->nombre} no esta en clientes.");
                continue;
            }
            $filas[] = ['cliente_id' => $cliente->id, 'dias_bond' => $bond ?: null, 'dias_loc' => $loc ?: null, 'habilitada' => (bool) $r->almacenaje_alerta_habilitado, 'hora_envio' => null, 'zona_horaria' => null, 'modo_prueba' => false,
                'estado_id' => $this->ctx->estado('alm_alerta_regla', 'activa'), 'origen_id' => $r->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_alerta_reglas', $filas, 100);
    }

    /** Una alerta por recibo (se enlaza por el numero de WR). */
    private function alertas(): void
    {
        $existentes = $this->ctx->mapaDe('alm_alertas');
        $recibos = DB::table('alm_recibos')->get(['id', 'numero', 'cliente_id'])->keyBy('numero');
        $filas = [];
        foreach (DB::table('almacen_almacenaje_alertas')->orderBy('id')->get() as $r) {
            if (isset($existentes[$r->id_origen])) {
                $this->ctx->contar('alm_alertas', 'ya_existian');
                continue;
            }
            $rec = $recibos[$r->wr_numero] ?? null;
            if (! $rec) {
                $this->ctx->pendiente('alm_alerta', $r->id_origen, 'wr_no_encontrado', "Alerta del WR {$r->wr_numero} sin recibo conciliado.");
                continue;
            }
            $filas[] = ['recibo_id' => $rec->id, 'cliente_id' => $rec->cliente_id, 'pais' => $r->country, 'po_numero' => $r->po_numero ? substr($r->po_numero, 0, 80) : null,
                'tramos_enviados' => implode(',', (array) json_decode((string) $r->tiers_enviado, true)) ?: '0', 'primer_envio_en' => Normaliza::fechaUtc($r->primero_enviado_en),
                'ultimo_envio_en' => Normaliza::fechaUtc($r->ultimo_enviado_en), 'cantidad_envios' => max(1, (int) $r->send_cantidad),
                'destinatarios_cantidad' => count((array) json_decode((string) $r->ultimo_enviado_hasta, true)), 'estado_id' => $this->ctx->estado('alm_alerta', 'registrada'),
                'origen_id' => $r->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_alertas', $filas, 200);
    }

    /** Corridas del proceso (ensayo o real) con su resultado resumido. */
    private function corridas(): void
    {
        $existentes = $this->ctx->mapaDe('alm_alerta_corridas');
        $filas = [];
        foreach (DB::table('almacen_almacenaje_alerta_corridas')->orderBy('id')->get() as $r) {
            if (isset($existentes[$r->id_origen])) {
                continue;
            }
            $res = (array) json_decode((string) $r->resultado, true);
            $filas[] = ['solicitada_en' => Normaliza::fechaUtc($r->requested_en), 'solicitada_por' => $r->requested_por ? substr($r->requested_por, 0, 80) : null, 'ensayo' => (bool) $r->prueba_corrida,
                'modo_prueba' => (bool) ($res['testMode'] ?? false), 'alertas_cantidad' => $res['alerts'] ?? null, 'terminada_en' => Normaliza::fechaUtc($r->finished_en),
                'error' => $r->error ? substr($r->error, 0, 1000) : null, 'estado_id' => $this->ctx->estado('alm_alerta_corrida', $r->estado === 'done' ? 'hecha' : 'con_error'),
                'origen_id' => $r->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_alerta_corridas', $filas, 50);
    }
}
