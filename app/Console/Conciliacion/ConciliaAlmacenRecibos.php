<?php

namespace App\Console\Conciliacion;

use App\Modulos\Maestros\Modelos\Cliente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * CONCILIACION DE RECIBOS DE ALMACEN (WR): pasa `almacen_recibos` (509) a `alm_recibos` y sus lineas de embalaje y por SKU, que vienen de
 * `storage/app/conciliacion/almacen_lineas.json` (preparado desde el cache local: en el volcado las lineas perdieron a su recibo padre).
 * El cliente se busca por nombre en `clientes` (y se crea si falta: el maestro de clientes de la referencia esta repartido en 5 lugares).
 * Un numero de WR repetido queda en pendientes. NO se copian datos del chofer.
 */
class ConciliaAlmacenRecibos
{
    private const ESTADOS = ['cancelled' => 'cancelado', 'merged' => 'fusionado', 'booked' => 'reservado'];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Recibos y luego sus lineas. */
    public function ejecutar(): void
    {
        $this->recibos();
        $this->lineas();
    }

    /** Cabeceras. */
    private function recibos(): void
    {
        $existentes = $this->ctx->mapaDe('alm_recibos');
        $numeros = DB::table('alm_recibos')->pluck('id', 'numero');
        $clientes = [];
        $filas = [];
        foreach (DB::table('almacen_recibos')->orderBy('id')->get() as $r) {
            if (isset($existentes[$r->id_origen])) {
                $this->ctx->contar('alm_recibos', 'ya_existian');
                continue;
            }
            $numero = trim((string) $r->wr_numero);
            if ($numero === '' || isset($numeros[$numero])) {
                $this->ctx->pendiente('alm_recibo', $r->id_origen, 'wr_numero_repetido_o_vacio', "WR {$numero} repetido o sin numero.");
                continue;
            }
            $numeros[$numero] = true;
            $nombre = trim((string) ($r->cliente_nombre ?: $r->empresa_nombre));
            if ($nombre === '') {
                $this->ctx->pendiente('alm_recibo', $r->id_origen, 'wr_sin_cliente', "WR {$numero} sin cliente.");
                continue;
            }
            $clientes[$nombre] ??= $this->cliente($nombre);
            $estado = $r->despachado_en ? 'despachado' : (self::ESTADOS[$r->lifecycle_estado] ?? 'recibido');
            $filas[] = [
                'numero' => substr($numero, 0, 30), 'cliente_id' => $clientes[$nombre], 'consignatario' => $r->consignatario_nombre ? substr($r->consignatario_nombre, 0, 160) : null, 'empresa' => $r->empresa_nombre ? substr($r->empresa_nombre, 0, 160) : null,
                'po_numero' => $r->po_numero ? substr($r->po_numero, 0, 80) : null, 'tipo_carga' => $r->cargo_tipo === 'BOND' ? 'BOND' : 'LOC', 'puerto_origen' => $r->desde_port ? substr($r->desde_port, 0, 10) : null, 'puerto_destino' => $r->hasta_port ? substr($r->hasta_port, 0, 10) : null,
                'awb_numero' => $r->awb_numero ? substr(preg_replace('/\D/', '', $r->awb_numero), 0, 20) : null, 'orden_servicio_numero' => $r->so_numero ? substr($r->so_numero, 0, 40) : null, 'piezas_declaradas' => $r->declared_piezas === null ? null : max(0, (int) $r->declared_piezas),
                'total_cantidad' => $r->total_cantidad === null ? null : max(0, (int) $r->total_cantidad), 'total_cbm' => $r->total_cbm, 'total_peso_kg' => $r->total_peso_kg, 'observaciones' => $r->observaciones ? substr($r->observaciones, 0, 1000) : null,
                'contenedor_numero' => $r->contenedor_numero ? substr($r->contenedor_numero, 0, 20) : null, 'recibido_en' => Normaliza::fechaUtc($r->creado_en), 'despachado_en' => Normaliza::fechaUtc($r->despachado_en),
                'motivo_cancelacion' => $r->cancel_motivo ? substr($r->cancel_motivo, 0, 255) : null, 'estado_id' => $this->ctx->estado('alm_recibo', $estado), 'origen_id' => $r->id_origen, 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('alm_recibos', $filas, 300);
    }

    /** Cliente por nombre (sin distinguir mayusculas); se crea con codigo derivado si no existe. */
    private function cliente(string $nombre): int
    {
        $c = Cliente::withoutGlobalScopes()->whereRaw('lower(nombre) = ?', [mb_strtolower($nombre)])->first();
        if ($c) {
            return $c->id;
        }
        $base = strtoupper(substr(Str::slug($nombre, ''), 0, 14)) ?: 'CLI';
        $codigo = $base;
        for ($i = 2; Cliente::withoutGlobalScopes()->where('codigo', $codigo)->exists(); $i++) {
            $codigo = $base . $i;
        }
        $this->ctx->contar('clientes', 'creados_desde_almacen');

        return Cliente::create(['codigo' => $codigo, 'nombre' => substr($nombre, 0, 160), 'estado_id' => $this->ctx->estado('cliente', 'activo')])->id;
    }

    /** Lineas de embalaje y por SKU de cada recibo conciliado. */
    private function lineas(): void
    {
        $archivo = storage_path('app/conciliacion/almacen_lineas.json');
        if (! is_file($archivo)) {
            $this->ctx->pendiente('alm_recibo_linea', null, 'archivo_de_lineas_ausente', 'Falta almacen_lineas.json (se prepara desde el cache local).');

            return;
        }
        $recibos = $this->ctx->mapaDe('alm_recibos');
        $yaL = DB::table('alm_recibo_lineas')->pluck('origen_id')->flip();
        $yaS = DB::table('alm_recibo_sku_lineas')->pluck('origen_id')->flip();
        $lineas = $skus = [];
        foreach ((array) json_decode((string) file_get_contents($archivo), true) as $origen => $d) {
            $id = $recibos[$origen] ?? null;
            if (! $id) {
                continue;
            }
            foreach ($d['lineas'] as $l) {
                if (isset($yaL[$l['id']])) {
                    continue;
                }
                $lineas[] = ['recibo_id' => $id, 'orden' => $l['orden'], 'embalaje' => $l['embalaje'] ? substr($l['embalaje'], 0, 30) : null, 'cantidad' => max(1, (int) $l['cant']), 'largo_cm' => $l['l'], 'ancho_cm' => $l['a'], 'alto_cm' => $l['h'],
                    'cbm' => $l['cbm'], 'peso_kg' => $l['kg'], 'mercancia_peligrosa' => $l['dg'], 'baterias_litio' => $l['lb'], 'ubicacion' => $l['ubi'] ? substr($l['ubi'], 0, 60) : null, 'observaciones' => $l['obs'] ? substr($l['obs'], 0, 500) : null,
                    'estado_id' => $this->ctx->estado('alm_recibo_linea', 'activa'), 'origen_id' => $l['id'], 'created_at' => now(), 'updated_at' => now()];
            }
            foreach ($d['sku'] as $s) {
                if (isset($yaS[$s['id']]) || ($s['sku'] ?? '') === '') {
                    continue;
                }
                $skus[] = ['recibo_id' => $id, 'sku' => substr($s['sku'], 0, 60), 'vin' => $s['vin'] ? substr($s['vin'], 0, 40) : null, 'case_pack' => $s['cp'], 'cantidad_recibida' => $s['rec'], 'estado_id' => $this->ctx->estado('alm_recibo_sku_linea', 'activa'), 'origen_id' => $s['id'], 'created_at' => now(), 'updated_at' => now()];
            }
        }
        $this->ctx->insertar('alm_recibo_lineas', $lineas, 500);
        $this->ctx->insertar('alm_recibo_sku_lineas', $skus, 500);
    }
}
