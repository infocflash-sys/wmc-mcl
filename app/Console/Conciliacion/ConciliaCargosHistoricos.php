<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CARGOS HISTORICOS: pasa los 5.871 cargos reales de la produccion (`fact_cargos`) a `aereo_cargos`, tal cual (cantidad, tarifa, total,
 * estado pendiente/facturado, fuente, ajustes manuales y exoneraciones de minimo). Cada cargo se enlaza con su guia por booking + AWB; los
 * de vuelo (`MANUAL_*`, sin guia) quedan sin guia. La factura de la referencia queda en `factura_origen_id` hasta que exista facturacion.
 * Correccion de un defecto de la referencia: un mismo concepto repetido en la misma guia (17 casos, algunos pendientes dos veces) entra
 * como DESCARTADO con motivo, para que no se facture dos veces; el original queda intacto.
 */
class ConciliaCargosHistoricos
{
    /** Nombre impreso en la referencia -> codigo de concepto de la replica (lo demas va al concepto historico). */
    private const CONCEPTOS = [
        'BUILD UP + K9 SCREENING + DROP OFF' => 'all_in_rate', 'PICK UP' => 'pickup_loose', 'BREAKDOWN' => 'break_down_air_pallets', 'HANDLING LOOSE CARGO' => 'handling_loose',
        'HANDLING LOOSE' => 'handling_loose', 'PICK UP - BUP' => 'bup_uld_transportation', 'WOODEN PALLET' => 'wooden_pallet', 'BUILD UP WOODEN PALLET' => 'buildup_wooden_pallet',
        'AWB FEE' => 'awb_fee', 'Airfreight' => 'airfreight', 'DROP OFF LOOSE' => 'drop_off_loose_cargo', 'NOT HANDLED BY MCL' => 'no_manejado_mcl',
        'ALL IN – PICK UP BUP + BREAKDOWN + LABELING + DOCS' => 'all_in_av_bup', 'ALL IN – PICK UP LOOSE + HANDLING LOOSE + LABELING + DOCS' => 'all_in_av_loose',
    ];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Importa los cargos que aun no estan (idempotente por `origen_id`). */
    public function ejecutar(): void
    {
        $ya = DB::table('aereo_cargos')->whereNotNull('origen_id')->pluck('id', 'origen_id');
        $conceptos = DB::table('tarifa_conceptos')->pluck('id', 'codigo');
        $historico = $this->conceptoHistorico();
        $vuelos = $this->ctx->mapaDe('aereo_vuelos');
        $guias = DB::table('aereo_guias')->pluck('booking_id', 'origen_id');
        $guiaIds = DB::table('aereo_guias')->pluck('id', 'origen_id');
        $activos = DB::table('aereo_cargos')->where('es_activo', 1)->whereNotNull('guia_id')->get(['guia_id', 'concepto_id'])->mapWithKeys(fn ($c) => ["{$c->guia_id}-{$c->concepto_id}" => true]);
        $clientes = [];
        $filas = [];
        foreach (DB::table('fact_cargos')->orderBy('id')->get() as $f) {
            if (isset($ya[$f->id_origen])) {
                $this->ctx->contar('aereo_cargos', 'ya_existian');
                continue;
            }
            $clientes[$f->cliente_nombre] ??= DB::table("clientes")->whereRaw("lower(nombre) = ?", [mb_strtolower((string) $f->cliente_nombre)])->orderByRaw("origen_id is null")->value("id");
            $vuelo = $vuelos[$f->vuelo_id_origen] ?? null;
            $clientes[$f->cliente_nombre] ??= $this->clienteNuevo((string) $f->cliente_nombre);
            $clave = $this->claveGuia($f);
            $guiaId = $f->scope === 'awb' ? ($guiaIds[$clave] ?? null) : null;
            $concepto = $conceptos[self::CONCEPTOS[$f->cargo_nombre] ?? ''] ?? $historico;
            $duplicado = $guiaId && isset($activos["{$guiaId}-{$concepto}"]);
            $descartado = $duplicado;
            $guiaId && ! $descartado && $activos["{$guiaId}-{$concepto}"] = true;
            $filas[] = [
                'cliente_id' => $clientes[$f->cliente_nombre], 'origen' => $this->origen($f->fuente), 'booking_id' => $guiaId ? ($guias[$clave] ?? null) : null, 'guia_id' => $guiaId, 'vuelo_id' => $vuelo, 'referencia' => $vuelo ? null : substr((string) $f->vuelo_id_origen, 0, 60),
                'concepto_id' => $concepto, 'nombre_cargo' => substr((string) $f->cargo_nombre, 0, 120), 'unidad' => $this->unidad($f), 'cantidad' => max(0, (float) $f->cantidad), 'tarifa' => $f->tarifa ?? 0,
                'tarifa_original' => $f->tarifa_ajustado_tarifa_tarifa, 'ajuste_motivo' => $f->tarifa_ajustado_tarifa ? 'Ajuste manual de tarifa en la referencia' : null, 'ajustado_en' => Normaliza::fechaUtc($f->tarifa_ajustado_cuando),
                'minimo_exonerado' => (bool) $f->minimo_waived_motivo, 'minimo_exonerado_motivo' => $f->minimo_waived_motivo ? substr($f->minimo_waived_motivo, 0, 255) : null,
                'monto' => $f->total ?? 0, 'moneda' => $f->moneda ?: 'USD', 'peso_bruto_kg' => $f->peso, 'peso_cobrable_kg' => $f->cobrable_peso, 'base_peso' => 'cobrable',
                'despachado_en' => Normaliza::fechaUtc($f->despachado_en ?: $f->creado_en) ?? now(), 'es_activo' => $descartado ? null : 1,
                'motivo_descarte' => $descartado ? 'Duplicado en la referencia (mismo concepto en la misma guia): se descarta para no facturar dos veces.' : null,
                'factura_origen_id' => $f->factura_id ? substr((string) $f->factura_id, 0, 40) : null,
                'estado_id' => $this->ctx->estado('cargo', $descartado ? 'descartado' : ($f->estado === 'invoiced' ? 'facturado' : 'pendiente')), 'origen_id' => $f->id_origen, 'created_at' => now(), 'updated_at' => now(),
            ];
            $duplicado && $this->ctx->pendiente('cargo', $f->id_origen, 'cargo_duplicado_descartado', "{$f->cliente_nombre} / {$f->cargo_nombre} repetido en la misma guia.");
        }
        $this->ctx->insertar('aereo_cargos', $filas, 300);
    }

    /** Cliente que figura en un cargo pero no en el maestro: se crea (codigo derivado del nombre) para no perder el cargo. */
    private function clienteNuevo(string $nombre): int
    {
        $base = strtoupper(substr(preg_replace("/[^A-Za-z0-9]/", "", $nombre), 0, 14)) ?: "CLI";
        $codigo = $base;
        for ($i = 2; DB::table("clientes")->where("codigo", $codigo)->exists(); $i++) {
            $codigo = $base . $i;
        }
        $this->ctx->contar("clientes", "creados_desde_cargos");

        return DB::table("clientes")->insertGetId(["codigo" => $codigo, "nombre" => substr($nombre, 0, 160), "estado_id" => $this->ctx->estado("cliente", "activo"), "created_at" => now(), "updated_at" => now()]);
    }

    /** Clave de guia `booking:awb` como la usa la conciliacion de bookings. */
    private function claveGuia(object $f): string
    {
        $awb = preg_replace('/\D/', '', (string) ($f->awb_2nd_leg ?: $f->awb_1st_leg));

        return explode('__', (string) $f->facturacion_unidad_id_origen)[0] . ':' . $awb;
    }

    /** Fuente de la referencia -> origen del cargo. */
    private function origen(?string $fuente): string
    {
        return match ($fuente) { 'auto' => 'historico', 'manual_recovery' => 'recuperado', default => 'manual' };
    }

    /** Unidad de cobro segun la referencia (KG / AWB / QTY). */
    private function unidad(object $f): string
    {
        return match ($f->unidad) { 'AWB' => 'por_awb', 'QTY' => (stripos((string) $f->cargo_nombre, 'PALLET') !== false ? 'por_pallet' : 'por_uld'), default => 'por_kg' };
    }

    /** Concepto para los cargos cuyo nombre no es de la configuracion automatica (manuales y otros); se crea una vez. */
    private function conceptoHistorico(): int
    {
        $id = DB::table('tarifa_conceptos')->where('codigo', 'cargo_historico')->value('id');

        return $id ?: DB::table('tarifa_conceptos')->insertGetId(['codigo' => 'cargo_historico', 'nombre' => 'Cargo manual o historico', 'categoria' => 'otros', 'unidad' => 'plano', 'regla_cantidad' => 'ninguna', 'moneda' => 'USD',
            'estado_id' => $this->ctx->estado('tarifa_concepto', 'activo'), 'created_at' => now(), 'updated_at' => now()]);
    }
}
