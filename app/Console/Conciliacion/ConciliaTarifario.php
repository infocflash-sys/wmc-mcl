<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * CONCILIACION DEL TARIFARIO: unifica los dos mecanismos de la referencia en el modelo propio.
 *  1) Catalogo: los 21 conceptos de la lista general (`fact_tarifa_tarifario`) + los conceptos que solo existen en la "bolsa" de claves
 *     de la ficha del cliente (pickup_loose, drop_off_bup, wooden_pallet, buildup_wp, all_in).
 *  2) Tarifas por cliente: cada `<concepto>_rate` de la bolsa (con su `_enabled`), las excepciones por aerolinea
 *     (`handling_bup_overrides`) y las excepciones por cliente (`fact_tarifa_cliente_excepciones`). Si una excepcion coincide con una tarifa
 *     de la bolsa, la tarifa de la bolsa queda y la excepcion se anota como pendiente (hay que decidir cual manda).
 *  3) Datos de facturacion del cliente (razon social, cuenta, condicion de pago, cargos automaticos, base de peso).
 * SUPUESTO a confirmar: la referencia no guarda fechas de vigencia, asi que cada tarifa vige desde el alta del cliente.
 */
class ConciliaTarifario
{
    /** Clave de la bolsa => [codigo de concepto, nombre si hay que crearlo, unidad, categoria]. Los que existen en la lista general usan su codigo. */
    private const BOLSA = [
        'handling_loose' => ['handling_loose', 'Handling Loose', 'por_kg', 'handling'], 'handling_bup' => ['build_up_air_pallets', 'Build Up Air Pallets', 'por_kg', 'handling'],
        'drop_off_loose' => ['drop_off_loose_cargo', 'Drop Off Loose Cargo', 'por_kg', 'handling'], 'drop_off_bup' => ['drop_off_bup', 'Drop Off BUP', 'por_kg', 'handling'],
        'pickup_loose' => ['pickup_loose', 'Pickup Loose Cargo', 'por_kg', 'transporte'], 'bup_pickup' => ['bup_uld_transportation', 'BUP/ULD Transportation', 'por_uld', 'transporte'],
        'screening' => ['k9_screening', 'K9 Screening', 'por_kg', 'screening'], 'breakdown' => ['break_down_air_pallets', 'Break Down Air Pallets', 'por_kg', 'handling'],
        'wooden_pallet' => ['wooden_pallet', 'Wooden Pallet', 'por_pallet', 'valor agregado'], 'buildup_wp' => ['buildup_wooden_pallet', 'Build Up Wooden Pallet', 'por_pallet', 'handling'],
        'all_in_flat' => ['all_in_rate', 'All In Rate (Handling + Screening)', 'por_kg', 'handling'],
    ];
    private const UNIDADES = ['per_kg' => 'por_kg', 'per_awb' => 'por_awb', 'per_pallet' => 'por_pallet', 'per_uld' => 'por_uld', 'flat' => 'plano', 'per_hour' => 'por_hora', 'per_box' => 'por_caja', 'per_oversize_unit' => 'por_unidad_excedida'];
    private const CATEGORIAS = ['handling' => 'handling', 'screening' => 'screening', 'transportation' => 'transporte', 'storage' => 'almacenaje', 'value_added' => 'valor agregado', 'dangerous_goods' => 'mercancia peligrosa'];

    private array $conceptos = [];   // codigo => id

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Codigo de concepto a partir de un nombre ("Break Down Air Pallets" => break_down_air_pallets). */
    private function codigo(string $nombre): string
    {
        return Str::slug($nombre, '_');
    }

    /** Devuelve el id del concepto; lo crea si no existe. */
    private function concepto(string $codigo, string $nombre, string $unidad, ?string $categoria, ?float $lista = null, ?float $minimo = null, bool $activo = true): int
    {
        if (isset($this->conceptos[$codigo])) {
            return $this->conceptos[$codigo];
        }
        $id = DB::table('tarifa_conceptos')->where('codigo', $codigo)->value('id');
        if (! $id) {
            $id = DB::table('tarifa_conceptos')->insertGetId([
                'codigo' => $codigo, 'nombre' => $nombre, 'categoria' => $categoria, 'unidad' => $unidad, 'tarifa_lista' => $lista, 'cargo_minimo' => $minimo, 'moneda' => 'USD',
                'estado_id' => $this->ctx->estado('tarifa_concepto', $activo ? 'activo' : 'inactivo'), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->ctx->contar('tarifa_conceptos', 'creadas');
        }

        return $this->conceptos[$codigo] = $id;
    }

    /** Ejecuta las tres cargas. */
    public function ejecutar(): void
    {
        foreach (DB::table('fact_tarifa_tarifario')->orderBy('sort_orden')->get() as $c) {
            $this->concepto($this->codigo($c->nombre), $c->nombre, self::UNIDADES[$c->unidad] ?? 'plano', self::CATEGORIAS[$c->category] ?? $c->category, (float) $c->precio, $c->minimo_cargo !== null ? (float) $c->minimo_cargo : null, (bool) $c->activo);
        }
        $clientes = DB::table('clientes')->whereNotNull('origen_id')->pluck('id', 'origen_id')->all();
        foreach (DB::table('clientes_firebase')->orderBy('id')->get() as $cf) {
            $clienteId = $clientes[$cf->id_origen] ?? null;
            $bolsa = json_decode((string) $cf->facturacion, true);
            if ($clienteId === null || ! is_array($bolsa)) {
                $this->ctx->pendiente('tarifario', $cf->id_origen, 'cliente_sin_facturacion', "Cliente {$cf->nombre}: sin ficha de facturacion enlazable.");
                continue;
            }
            $desde = substr((string) ($cf->creado_en ?: '2026-01-01'), 0, 10);
            $this->facturacion($clienteId, $bolsa);
            $this->tarifasDeLaBolsa($clienteId, $cf->nombre, $bolsa, $desde);
        }
        $this->excepciones($clientes, DB::table('clientes_firebase')->pluck('creado_en', 'id_origen')->all());
    }

    /** Datos de facturacion del cliente (una fila por cliente). */
    private function facturacion(int $clienteId, array $b): void
    {
        if (DB::table('clientes_facturacion')->where('cliente_id', $clienteId)->exists()) {
            $this->ctx->contar('clientes_facturacion', 'ya_existian');

            return;
        }
        DB::table('clientes_facturacion')->insert([
            'cliente_id' => $clienteId, 'razon_social' => isset($b['company_legal_name']) ? substr($b['company_legal_name'], 0, 160) : null, 'id_fiscal' => isset($b['tax_id']) ? substr($b['tax_id'], 0, 40) : null,
            'numero_cuenta' => isset($b['account_number']) ? substr($b['account_number'], 0, 40) : null, 'direccion_facturacion' => isset($b['billing_address']) ? substr($b['billing_address'], 0, 255) : null,
            'condicion_pago_dias' => $b['payment_terms_days'] ?? null, 'condicion_pago_texto' => isset($b['payment_terms_label']) ? substr($b['payment_terms_label'], 0, 20) : null,
            'cargos_automaticos' => (int) ($b['auto_charges_enabled'] ?? false), 'base_peso' => ($b['billing_weight_source'] ?? '') === 'gross' ? 'bruto' : 'cobrable',
            'estado_id' => $this->ctx->estado('cliente_facturacion', 'activo'), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->ctx->contar('clientes_facturacion', 'creadas');
    }

    /** Inserta una tarifa vigente si no existe ya la misma clave de origen. */
    private function tarifa(int $clienteId, int $conceptoId, ?int $aerolineaId, ?string $aerolineaTexto, float $tarifa, ?float $minimo, bool $habilitada, string $desde, string $origen): void
    {
        if (DB::table('tarifas_cliente')->where('origen_id', $origen)->exists()) {
            $this->ctx->contar('tarifas_cliente', 'ya_existian');

            return;
        }
        if (DB::table('tarifas_cliente')->where(['cliente_id' => $clienteId, 'concepto_id' => $conceptoId, 'es_vigente' => 1])->where(fn ($q) => $aerolineaId ? $q->where('aerolinea_id', $aerolineaId) : $q->whereNull('aerolinea_id'))->exists()) {
            $this->ctx->pendiente('tarifario', $origen, 'tarifa_duplicada', 'Ya hay una tarifa vigente para ese cliente, concepto y aerolinea: decidir cual manda.');

            return;
        }
        DB::table('tarifas_cliente')->insert([
            'cliente_id' => $clienteId, 'concepto_id' => $conceptoId, 'aerolinea_id' => $aerolineaId, 'aerolinea_texto' => $aerolineaTexto ? substr(trim($aerolineaTexto), 0, 80) : null, 'tarifa' => $tarifa,
            'cargo_minimo' => $minimo, 'moneda' => 'USD', 'habilitada' => (int) $habilitada, 'vigente_desde' => $desde, 'es_vigente' => 1,
            'estado_id' => $this->ctx->estado('tarifa_cliente', 'vigente'), 'origen_id' => $origen, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->ctx->contar('tarifas_cliente', 'creadas');
    }

    /** Aerolinea por nombre aproximado (sin distinguir mayusculas ni espacios sobrantes); null si no coincide. */
    private function aerolinea(string $texto): ?int
    {
        $t = strtoupper(trim($texto));

        return DB::table('aerolineas')->whereRaw('UPPER(nombre) = ?', [$t])->orWhereRaw('UPPER(codigo_iata) = ?', [$t])->value('id');
    }

    /** Una tarifa por cada `<concepto>_rate` de la bolsa, y las excepciones por aerolinea de handling_bup. */
    private function tarifasDeLaBolsa(int $clienteId, string $nombre, array $b, string $desde): void
    {
        foreach (self::BOLSA as $clave => [$codigo, $nombreConcepto, $unidad, $categoria]) {
            $tasa = $b[$clave === 'all_in_flat' ? 'all_in_flat_rate' : "{$clave}_rate"] ?? null;
            if (! is_numeric($tasa)) {
                continue;
            }
            $habilitada = (bool) ($b["{$clave}_enabled"] ?? true);
            $conceptoId = $this->concepto($codigo, $nombreConcepto, $unidad, $categoria);
            $this->tarifa($clienteId, $conceptoId, null, null, (float) $tasa, null, $habilitada, $desde, "{$clienteId}:{$clave}");
            foreach ($b["{$clave}_overrides"] ?? [] as $i => $o) {
                $this->tarifa($clienteId, $conceptoId, $this->aerolinea($o['airline'] ?? ''), $o['airline'] ?? null, (float) ($o['rate'] ?? 0), null, $habilitada, $desde, "{$clienteId}:{$clave}:ov{$i}");
            }
        }
    }

    /** Excepciones por cliente de la lista nueva: el concepto se busca por nombre y, si no existe, se crea. */
    private function excepciones(array $clientes, array $creadoEn): void
    {
        foreach (DB::table('fact_tarifa_cliente_excepciones')->orderBy('id')->get() as $e) {
            $cliente = DB::table('clientes_firebase')->where('id', $e->cliente_id)->value('id_origen');
            $clienteId = $clientes[$cliente ?? ''] ?? null;
            if ($clienteId === null) {
                $this->ctx->pendiente('tarifario', $e->id_origen, 'excepcion_sin_cliente', "{$e->cliente_nombre}: excepcion sin cliente enlazable.");
                continue;
            }
            $unidad = self::UNIDADES[$e->unidad] ?? 'plano';
            $conceptoId = $this->concepto($this->codigo($e->tarifa_nombre), $e->tarifa_nombre, $unidad, self::CATEGORIAS[$e->category] ?? $e->category);
            $desde = substr((string) ($creadoEn[$cliente] ?? '2026-01-01'), 0, 10);
            $this->tarifa($clienteId, $conceptoId, $e->aerolinea ? $this->aerolinea($e->aerolinea) : null, $e->aerolinea, (float) $e->precio, $e->minimo_cargo !== null ? (float) $e->minimo_cargo : null, (bool) $e->activo, $desde, "exc:{$e->id_origen}");
        }
    }
}
