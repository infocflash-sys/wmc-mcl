<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE TRANSPORTE TERCERIZADO: proveedores (con alias), tarifas con sus valores, cola de choferes, llegadas y facturas de
 * proveedor con sus lineas, desde el volcado `transp_*`. Datos personales: NO se traen el nombre del chofer, la patente ni el GPS de la
 * cola (solo proveedor, horas, estado y la orden de entrega vinculada), ni el chofer de las llegadas y de las lineas de factura.
 * Idempotente por `origen_id`.
 */
class ConciliaTransporte
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Corre todas las etapas en orden (cada una depende de la anterior). */
    public function ejecutar(): void
    {
        $this->proveedores();
        $this->tarifas();
        $this->cola();
        $this->llegadas();
        $this->facturas();
    }

    /** Proveedores y sus alias; el retiro por defecto sale de los "vendors" de la referencia. */
    private function proveedores(): void
    {
        $hechos = $this->ctx->mapaDe('trp_proveedores');
        $filas = [];
        foreach (DB::table('transp_proveedores')->orderBy('id')->get() as $p) {
            isset($hechos[$p->id_origen]) || $filas[] = ['codigo' => $p->id_origen, 'nombre' => $p->nombre, 'cobra' => (bool) $p->cobra, 'estado_id' => $this->ctx->estado('trp_proveedor', 'activa'), 'origen_id' => $p->id_origen] + $this->ctx->sello();
        }
        $this->ctx->insertar('trp_proveedores', $filas);
        $mapa = $this->ctx->mapaDe('trp_proveedores');
        foreach (DB::table('transp_proveedores_vendors')->where('retiro_default', 1)->pluck('nombre') as $n) {
            DB::table('trp_proveedores')->where('codigo', str_starts_with(strtoupper($n), 'GEO') ? 'GEO' : 'COT')->update(['retiro_por_defecto' => true]);
        }
        $ya = DB::table('trp_proveedor_alias')->pluck('origen_id')->flip();
        $alias = [];
        foreach (DB::table('transp_proveedores')->get() as $p) {
            foreach (json_decode((string) $p->alias, true) ?: [] as $i => $a) {
                $clave = $p->id_origen . '#' . mb_strtolower($a);
                isset($ya[$clave]) || isset($alias[$clave]) || $alias[$clave] = ['proveedor_id' => $mapa[$p->id_origen], 'alias' => mb_substr($a, 0, 80), 'estado_id' => $this->ctx->estado('trp_alias', 'activa'), 'origen_id' => $clave] + $this->ctx->sello();
            }
        }
        $this->ctx->insertar('trp_proveedor_alias', array_values($alias));
    }

    /** Tarifas con vigencia y sus valores (los arreglos por dia de la semana se guardan como clave_1..clave_7). */
    private function tarifas(): void
    {
        $prov = DB::table('trp_proveedores')->pluck('id', 'codigo')->all();
        $hechas = $this->ctx->mapaDe('trp_tarifas');
        foreach (DB::table('transp_tarifas')->orderBy('id')->get() as $t) {
            if (isset($hechas[$t->id_origen])) {
                continue;
            }
            $reglas = json_decode((string) $t->reglas, true) ?: [];
            $id = DB::table('trp_tarifas')->insertGetId(['proveedor_id' => $prov[$t->proveedor] ?? null, 'codigo' => $t->id_origen, 'modo' => $reglas['modo'] ?? 'viaje', 'vigente_desde' => $t->vigente_desde,
                'vigente_hasta' => $t->vigente_hasta, 'nota' => $t->nota ? mb_substr($t->nota, 0, 255) : null, 'estado_id' => $this->ctx->estado('trp_tarifa', 'activa'), 'origen_id' => $t->id_origen] + $this->ctx->sello());
            $this->ctx->contar('trp_tarifas', 'creadas');
            $filas = [];
            foreach ($reglas as $clave => $valor) {
                foreach (is_array($valor) ? array_values($valor) : [$clave => $valor] as $k => $v) {
                    if (! is_numeric($v)) {
                        continue;
                    }
                    $nombre = is_array($valor) ? $clave . '_' . ($k + 1) : $clave;
                    $filas[] = ['tarifa_id' => $id, 'clave' => mb_substr($nombre, 0, 40), 'valor' => $v, 'estado_id' => $this->ctx->estado('trp_tarifa_regla', 'activa'), 'origen_id' => $t->id_origen . '#' . $nombre] + $this->ctx->sello();
                }
            }
            $this->ctx->insertar('trp_tarifa_reglas', $filas);
        }
    }

    /** Cola de choferes SIN datos personales: proveedor, horas, estado y la orden de entrega vinculada. */
    private function cola(): void
    {
        $hechas = $this->ctx->mapaDe('trp_cola_choferes');
        $prov = DB::table('trp_proveedores')->pluck('id', 'codigo')->all();
        $porVendor = DB::table('transp_proveedores_vendors')->pluck('nombre', 'id')->map(fn ($n) => $prov[str_starts_with(strtoupper($n), 'GEO') ? 'GEO' : 'COT'] ?? null)->all();
        $ordenes = DB::table('aereo_ordenes_entrega')->whereNotNull('origen_id')->pluck('id', 'origen_id')->all();
        $filas = [];
        foreach (DB::table('transp_chofer_cola')->orderBy('id')->get() as $c) {
            if (isset($hechas[$c->id_origen])) {
                continue;
            }
            $filas[] = ['proveedor_id' => $porVendor[$c->proveedor_id] ?? null, 'anunciado_en' => $c->creado_en, 'vence_en' => $c->vence_en, 'orden_entrega_id' => $ordenes[$c->vinculado_do_id_origen] ?? null,
                'estado_id' => $this->ctx->estado('trp_cola', ['linked' => 'vinculada', 'waiting' => 'esperando'][$c->estado] ?? 'vencida'), 'origen_id' => $c->id_origen] + $this->ctx->sello();
        }
        $this->ctx->insertar('trp_cola_choferes', $filas);
    }

    /** Llegadas de camiones (QR o manual) SIN chofer ni coordenadas: solo la distancia a la bodega. */
    private function llegadas(): void
    {
        $hechas = $this->ctx->mapaDe('trp_llegadas');
        $prov = DB::table('trp_proveedores')->pluck('id', 'codigo')->all();
        $filas = [];
        foreach (DB::table('transp_ts_llegadas')->orderBy('id')->get() as $l) {
            if (isset($hechas[$l->id_origen])) {
                continue;
            }
            $filas[] = ['dia' => $l->dia, 'hora' => $l->hora ? mb_substr($l->hora, 0, 5) : null, 'proveedor_id' => $prov[$l->proveedor] ?? null, 'equipo' => $l->equipo, 'origen' => $l->origen ?: 'manual',
                'distancia_m' => $l->dist_m, 'motivo' => $l->motivo ? mb_substr($l->motivo, 0, 160) : null, 'atendida_en' => $l->atendido_en,
                'estado_id' => $this->ctx->estado('trp_llegada', $l->estado === 'duplicada' ? 'duplicada' : 'registrada'), 'origen_id' => $l->id_origen] + $this->ctx->sello();
        }
        $this->ctx->insertar('trp_llegadas', $filas);
    }

    /** Facturas de proveedor con sus lineas (sin chofer, sin archivo, sin el texto de la lectura por IA). */
    private function facturas(): void
    {
        $hechas = $this->ctx->mapaDe('trp_facturas');
        $prov = DB::table('trp_proveedores')->pluck('id', 'codigo')->all();
        foreach (DB::table('transp_facturas')->orderBy('id')->get() as $f) {
            if (isset($hechas[$f->id_origen])) {
                continue;
            }
            $estado = in_array($f->estado, ['a_revisar', 'sin_dudas', 'confirmada', 'anulada'], true) ? $f->estado : 'a_revisar';
            $id = DB::table('trp_facturas')->insertGetId(['numero' => $f->numero ? mb_substr($f->numero, 0, 40) : null, 'proveedor_id' => $prov[$f->proveedor] ?? null, 'tipo_doc' => $f->tipo_doc ?: 'factura',
                'fecha' => $f->fecha, 'vence' => $f->vence, 'total' => ($f->total_cent ?? 0) / 100, 'suma_lineas' => ($f->suma_cent ?? 0) / 100, 'lineas_con_dudas' => (int) $f->lineas_con_dudas,
                'motivo_anulacion' => $f->motivo_anulacion ? mb_substr($f->motivo_anulacion, 0, 255) : null, 'estado_id' => $this->ctx->estado('trp_factura', $estado), 'origen_id' => $f->id_origen] + $this->ctx->sello());
            $this->ctx->contar('trp_facturas', 'creadas');
            $filas = [];
            foreach (DB::table('transp_facturas_lineas')->where('padre_id', $f->id)->orderBy('n')->get() as $l) {
                $filas[] = ['factura_id' => $id, 'n' => $l->n, 'tipo' => mb_substr((string) $l->tipo, 0, 20), 'descripcion' => $l->descripcion ? mb_substr($l->descripcion, 0, 255) : null, 'cantidad' => $l->cantidad,
                    'tarifa' => $l->tarifa, 'monto' => ($l->monto_cent ?? 0) / 100, 'fecha' => $l->fecha, 'unidades' => $l->unidades, 'estado_id' => $this->ctx->estado('trp_factura_linea', 'vigente'),
                    'origen_id' => $f->id_origen . '#' . $l->n] + $this->ctx->sello();
            }
            $this->ctx->insertar('trp_factura_lineas', $filas);
        }
        // Duplicadas y reemplazos apuntan a otra factura: se resuelven cuando ya existen todas.
        foreach (DB::table('transp_facturas')->where(fn ($q) => $q->whereNotNull('duplicada_de_id')->orWhereNotNull('reemplaza_a_id'))->get() as $f) {
            $id = DB::table('trp_facturas')->where('origen_id', $f->id_origen)->value('id');
            $dup = $f->duplicada_de_id ? DB::table('trp_facturas')->where('origen_id', DB::table('transp_facturas')->where('id', $f->duplicada_de_id)->value('id_origen'))->value('id') : null;
            $rem = $f->reemplaza_a_id ? DB::table('trp_facturas')->where('origen_id', DB::table('transp_facturas')->where('id', $f->reemplaza_a_id)->value('id_origen'))->value('id') : null;
            DB::table('trp_facturas')->where('id', $id)->whereNull('duplicada_de_id')->whereNull('reemplaza_a_id')->update(['duplicada_de_id' => $dup, 'reemplaza_a_id' => $rem]);
        }
    }
}
