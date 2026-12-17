<?php

namespace App\Console\Conciliacion;

use App\Modulos\Maestros\Modelos\Cliente;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE AVIANCA, TARIFA Y LIQUIDACIONES: la tarifa plana de Tampa Cargo (USD 0,205/kg, plazo N15) con sus 4 escalones sin
 * aplicar, las 21 facturas de handling `av_invoices` (borrador/emitida/anulada) con sus lineas, vuelos y cargos manuales, y las 4
 * facturas de Tampa armadas desde Excel (`tampa_cargo_invoices`) con sus 1.130 guias. Estados: draft -> borrador, sent -> emitida,
 * void -> anulada. Las 6 emitidas "real_laura" se cargaron en la referencia sin detalle (son la factura real de un tercero): quedan
 * como origen "externa". No se copian los correos de contacto ni las rutas de archivos de Storage.
 */
class ConciliaAviancaLiquidaciones
{
    private const ESTADOS = ['draft' => 'borrador', 'sent' => 'emitida', 'void' => 'anulada'];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Tarifa y luego los dos juegos de liquidaciones con sus hijas. */
    public function ejecutar(): void
    {
        $cliente = Cliente::where('nombre', 'like', 'TAMPA CARGO%')->orderBy('id')->value('id');
        if (! $cliente) {
            $this->ctx->pendiente('avi_liquidacion', null, 'cliente_no_encontrado', 'Tampa Cargo no esta en clientes.');

            return;
        }
        $this->tarifa($cliente);
        $this->facturas($cliente);
        $this->tampa($cliente);
    }

    /** La unica tarifa de la referencia (modo plano) y sus escalones. */
    private function tarifa(int $cliente): void
    {
        $c = DB::table('av_facturacion_config')->first();
        if (! $c || isset($this->ctx->mapaDe('avi_tarifas')[$c->id_origen])) {
            return;
        }
        $id = DB::table('avi_tarifas')->insertGetId(['cliente_id' => $cliente, 'modo' => 'plana', 'tarifa_kg' => $c->fija_tarifa, 'moneda' => 'USD', 'plazo_dias' => $c->pago_plazo_dias,
            'plazo_etiqueta' => $c->pago_plazo_etiqueta, 'direccion_facturacion' => $c->cliente_direccion, 'identificacion_fiscal' => $c->impuesto_id,
            'estado_id' => $this->ctx->estado('avi_tarifa', 'vigente'), 'origen_id' => $c->id_origen, 'created_at' => now(), 'updated_at' => now()]);
        $filas = [];
        foreach (DB::table('av_facturacion_config_brackets')->orderBy('min_kg')->get() as $b) {
            $filas[] = ['tarifa_id' => $id, 'desde_kg' => $b->min_kg, 'hasta_kg' => $b->max_kg, 'tarifa_kg' => $b->tarifa_per_kg, 'estado_id' => $this->ctx->estado('avi_escalon', 'vigente'),
                'origen_id' => 'esc-' . $b->id, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('avi_tarifa_escalones', $filas);
        $this->ctx->contar('avi_tarifas', 'creadas');
    }

    /** Fila de cabecera comun a las dos clases de factura. */
    private function cabecera(int $cliente, array $d): array
    {
        return $d + ['cliente_id' => $cliente, 'tarifa_id' => DB::table('avi_tarifas')->value('id'), 'modo' => 'plana', 'moneda' => 'USD', 'created_at' => now(), 'updated_at' => now()];
    }

    /** Facturas de handling por vuelos/quincena: cabecera, vuelos, lineas y cargos manuales. */
    private function facturas(int $cliente): void
    {
        $existentes = $this->ctx->mapaDe('avi_liquidaciones');
        $filas = [];
        foreach (DB::table('av_facturas')->orderBy('id')->get() as $f) {
            if (isset($existentes[$f->id_origen])) {
                $this->ctx->contar('avi_liquidaciones', 'ya_existian');
                continue;
            }
            $estado = self::ESTADOS[$f->estado] ?? 'borrador';
            $filas[] = $this->cabecera($cliente, ['numero' => $f->factura_numero, 'origen_tipo' => $f->fuente ? 'externa' : 'calculada', 'periodo_etiqueta' => $f->periodo,
                'periodo_inicio' => $f->periodo_inicio, 'periodo_fin' => $f->periodo_fin, 'emitida_el' => $estado === 'emitida' ? mb_substr((string) $f->fecha, 0, 10) : null,
                'vence_el' => $f->vencimiento_fecha, 'referencia' => $f->reference ? mb_substr($f->reference, 0, 255) : null, 'tarifa_kg' => $f->fija_tarifa, 'kg_total' => (float) $f->total_kg,
                'subtotal' => (float) $f->subtotal, 'ajuste' => (float) $f->ajuste, 'ajuste_nota' => $f->ajuste_nota, 'total' => (float) $f->total,
                'motivo_anulacion' => $estado === 'anulada' ? 'Anulada en la referencia (el motivo no se registraba)' : null,
                'estado_id' => $this->ctx->estado('avi_liquidacion', $estado), 'origen_id' => $f->id_origen]);
        }
        $this->ctx->insertar('avi_liquidaciones', $filas, 100);
        $this->hijasDeFacturas();
    }

    /** Vuelos, lineas y cargos de las facturas ya cargadas (claves de origen: padre-fila). */
    private function hijasDeFacturas(): void
    {
        $liqs = $this->ctx->mapaDe('avi_liquidaciones');
        $origenFactura = DB::table('av_facturas')->pluck('id_origen', 'id');
        $vuelosOrigen = DB::table('av_vuelos')->pluck('id_origen', 'id');
        $vuelos = DB::table('avi_vuelos')->whereNotNull('origen_id')->pluck('id', 'origen_id');
        $e = fn (string $ent, string $c) => $this->ctx->estado($ent, $c);

        $hechas = $this->ctx->mapaDe('avi_liquidacion_vuelos');
        $filas = [];
        foreach (DB::table('av_facturas_vuelos')->orderBy('id')->get() as $v) {
            $k = $v->padre_id . '-' . $v->id;
            if (isset($hechas[$k]) || ! ($liq = $liqs[$origenFactura[$v->padre_id] ?? ''] ?? null)) {
                continue;
            }
            $filas[] = ['liquidacion_id' => $liq, 'vuelo_id' => $vuelos[$vuelosOrigen[$v->vuelo_id] ?? ''] ?? null, 'numero_vuelo' => $v->vuelo_numero ?: '?', 'fecha' => $v->fecha ? mb_substr($v->fecha, 0, 10) : null,
                'kg_total' => (float) $v->total_kg, 'estado_id' => $e('avi_liq_vuelo', 'incluido'), 'origen_id' => $k, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('avi_liquidacion_vuelos', $filas, 300);

        $hechas = $this->ctx->mapaDe('avi_liquidacion_lineas');
        $filas = [];
        foreach (DB::table('av_facturas_lineas')->orderBy('id')->get() as $l) {
            $k = $l->padre_id . '-' . $l->id;
            if (isset($hechas[$k]) || ! ($liq = $liqs[$origenFactura[$l->padre_id] ?? ''] ?? null)) {
                continue;
            }
            $filas[] = ['liquidacion_id' => $liq, 'numero_vuelo' => $l->vuelo_numero, 'awb_numero' => mb_substr((string) $l->awb_numero, 0, 20), 'kg_bruto' => (float) $l->gross_peso_kg,
                'kg_facturable' => (float) ($l->whr_peso_kg ?? $l->gross_peso_kg), 'tarifa_kg' => $l->tarifa, 'total' => (float) $l->total, 'estado_id' => $e('avi_liq_linea', 'vigente'),
                'origen_id' => $k, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('avi_liquidacion_lineas', $filas, 500);

        $hechas = $this->ctx->mapaDe('avi_liquidacion_cargos');
        $filas = [];
        foreach (DB::table('av_facturas_manual_cargos')->orderBy('id')->get() as $c) {
            $k = $c->padre_id . '-' . $c->id;
            if (isset($hechas[$k]) || ! ($liq = $liqs[$origenFactura[$c->padre_id] ?? ''] ?? null)) {
                continue;
            }
            $filas[] = ['liquidacion_id' => $liq, 'descripcion' => mb_substr((string) $c->descripcion, 0, 200), 'cantidad' => (float) $c->cantidad, 'tarifa' => (float) $c->tarifa, 'total' => (float) $c->total,
                'estado_id' => $e('avi_liq_cargo', 'vigente'), 'origen_id' => $k, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('avi_liquidacion_cargos', $filas);
    }

    /** Facturas de Tampa armadas desde Excel: la linea trae kilos y piezas; el total se calcula con la tarifa de la cabecera. */
    private function tampa(int $cliente): void
    {
        $existentes = $this->ctx->mapaDe('avi_liquidaciones');
        $filas = [];
        foreach (DB::table('av_tampa_cargo_facturas')->orderBy('id')->get() as $f) {
            if (isset($existentes[$f->id_origen])) {
                $this->ctx->contar('avi_liquidaciones', 'ya_existian');
                continue;
            }
            $estado = self::ESTADOS[$f->estado] ?? 'borrador';
            $filas[] = $this->cabecera($cliente, ['numero' => $f->factura_numero, 'origen_tipo' => 'excel', 'periodo_etiqueta' => $f->periodo_etiqueta, 'periodo_inicio' => $f->periodo_inicio,
                'periodo_fin' => $f->periodo_fin, 'emitida_el' => $estado === 'emitida' ? $f->issue_fecha : null, 'vence_el' => $f->vencimiento_fecha, 'referencia' => $f->reference,
                'tarifa_kg' => $f->tarifa_per_kg, 'kg_total' => (float) $f->total_kg, 'subtotal' => (float) $f->total_monto, 'total' => (float) $f->total_monto,
                'archivo_detalle' => $f->fuente_excel_nombre_archivo ? mb_substr($f->fuente_excel_nombre_archivo, 0, 160) : null, 'estado_id' => $this->ctx->estado('avi_liquidacion', $estado),
                'origen_id' => $f->id_origen]);
        }
        $this->ctx->insertar('avi_liquidaciones', $filas, 50);
        $liqs = $this->ctx->mapaDe('avi_liquidaciones');
        $tarifas = DB::table('av_tampa_cargo_facturas')->pluck('tarifa_per_kg', 'id');
        $origenes = DB::table('av_tampa_cargo_facturas')->pluck('id_origen', 'id');
        $hechas = $this->ctx->mapaDe('avi_liquidacion_lineas');
        $lineas = [];
        foreach (DB::table('av_tampa_cargo_factura_lineas')->orderBy('id')->get() as $l) {
            $k = 'tampa-' . $l->id;
            if (isset($hechas[$k]) || ! ($liq = $liqs[$origenes[$l->factura_id] ?? ''] ?? null)) {
                continue;
            }
            $tarifa = (float) ($tarifas[$l->factura_id] ?? 0);
            $lineas[] = ['liquidacion_id' => $liq, 'awb_numero' => mb_substr((string) $l->awb_numero, 0, 20), 'fecha' => $this->fecha($l->fecha), 'kg_bruto' => (float) $l->totweight,
                'kg_facturable' => (float) $l->totweight, 'piezas' => $l->totpieces, 'tarifa_kg' => $tarifa, 'total' => round($l->totweight * $tarifa, 2),
                'estado_id' => $this->ctx->estado('avi_liq_linea', 'vigente'), 'origen_id' => $k, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('avi_liquidacion_lineas', $lineas, 500);
    }

    /** Fecha del Excel de Tampa: llega como AAAA-MM-DD o como DD/MM/AAAA; lo que no se puede leer queda vacio. */
    private function fecha(?string $texto): ?string
    {
        if (! $texto) {
            return null;
        }
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $texto, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return preg_match('/^\d{4}-\d{2}-\d{2}/', $texto) ? mb_substr($texto, 0, 10) : null;
    }
}
