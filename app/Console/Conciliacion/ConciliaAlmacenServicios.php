<?php

namespace App\Console\Conciliacion;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Modulos\Maestros\Modelos\EmpresaTransporte;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * CONCILIACION DE SERVICIOS DE BODEGA: `bodega_ordenes` (98; las 5 borradas en la referencia quedan anuladas), sus servicios (133),
 * guias de carga y de desarmado (22 + 12), inspecciones (23), documentos (62, solo nombre y ruta), ordenes de entrega (34) con los hitos
 * del seguimiento (16). NO se copian: chofer, receptor, PIN, patente, fotos, GPS ni correos de personas.
 * Los cargos y facturas de estos servicios (`bodega_facturacion_cargos`, `bodega_facturas`) van con la facturacion global.
 */
class ConciliaAlmacenServicios
{
    private const ORDEN = ['requested' => 'solicitada', 'checked_in' => 'ingresada', 'received' => 'recibida', 'in_progress' => 'en_proceso', 'completed' => 'completada', 'billed' => 'facturada'];
    private const ITEM = ['pending' => 'pendiente', 'in_progress' => 'en_proceso', 'completed' => 'completado'];
    private const ENTREGA = ['active' => 'activa', 'complete' => 'completa', 'delivered' => 'entregada'];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Ordenes y todo lo que cuelga de ellas. */
    public function ejecutar(): void
    {
        $this->ordenes();
        $this->items();
        $this->awbs();
        $this->inspecciones();
        $this->documentos();
        $this->entregas();
    }

    /** Cliente por nombre (se crea si falta: el maestro de la referencia esta repartido). */
    private function cliente(string $nombre): int
    {
        $c = Cliente::withoutGlobalScopes()->whereRaw('lower(nombre) = ?', [mb_strtolower($nombre)])->orderByRaw('origen_id is null')->first();
        if ($c) {
            return $c->id;
        }
        $base = strtoupper(substr(Str::slug($nombre, ''), 0, 14)) ?: 'CLI';
        $codigo = $base;
        for ($i = 2; Cliente::withoutGlobalScopes()->where('codigo', $codigo)->exists(); $i++) {
            $codigo = $base . $i;
        }
        $this->ctx->contar('clientes', 'creados_desde_servicios');

        return Cliente::create(['codigo' => $codigo, 'nombre' => substr($nombre, 0, 160), 'estado_id' => $this->ctx->estado('cliente', 'activo')])->id;
    }

    /** Mapa id de la tabla replica -> id_origen (para traducir los "padre_id" numericos del volcado). */
    private function origenes(string $tabla): array
    {
        return DB::table($tabla)->pluck('id_origen', 'id')->all();
    }

    /** Cabeceras de orden. */
    private function ordenes(): void
    {
        $existentes = $this->ctx->mapaDe('alm_servicio_ordenes');
        $numeros = DB::table('alm_servicio_ordenes')->pluck('id', 'numero');
        $recibos = $this->ctx->mapaDe('alm_recibos');
        $repRec = $this->origenes('almacen_recibos');
        $filas = [];
        foreach (DB::table('bodega_ordenes')->orderBy('id')->get() as $r) {
            if (isset($existentes[$r->id_origen])) {
                $this->ctx->contar('alm_servicio_ordenes', 'ya_existian');
                continue;
            }
            $numero = trim((string) $r->so_numero);
            if ($numero === '' || isset($numeros[$numero]) || ! trim((string) $r->cliente_nombre)) {
                $this->ctx->pendiente('alm_servicio_orden', $r->id_origen, 'orden_sin_numero_cliente_o_repetida', "Orden {$numero} sin numero, sin cliente o repetida.");
                continue;
            }
            $numeros[$numero] = true;
            $estado = $r->borrado_en ? 'anulada' : (self::ORDEN[$r->global_estado] ?? 'solicitada');
            $filas[] = [
                'numero' => substr($numero, 0, 30), 'cliente_id' => $this->cliente(trim($r->cliente_nombre)), 'awb_numero' => $r->awb_numero ? substr($r->awb_numero, 0, 40) : null,
                'referencia' => $r->reference ? substr($r->reference, 0, 60) : null, 'piezas_declaradas' => $r->declared_piezas === null ? null : max(0, (int) $r->declared_piezas), 'peso_declarado_kg' => $r->declared_peso,
                'descripcion_carga' => $r->cargo_descripcion ? substr($r->cargo_descripcion, 0, 160) : null, 'tipo_carga' => in_array($r->cargo_tipo, ['GENERAL', 'DG', 'SPECIAL', 'OTHER'], true) ? $r->cargo_tipo : 'GENERAL',
                'modo_carga' => $r->cargo_modo === 'BOND' ? 'BOND' : 'LOC', 'notas' => $r->notas ? substr($r->notas, 0, 255) : null,
                'recibo_id' => $r->wr_id ? ($recibos[$repRec[$r->wr_id] ?? ''] ?? null) : null, 'solo_transporte' => (bool) $r->transport_only, 'solo_tarifa' => (bool) $r->tarifa_only,
                'transporte_tipo' => $r->transport_tipo ? substr($r->transport_tipo, 0, 20) : null, 'bup_cantidad' => $r->bup_cantidad, 'retiro_desde' => $r->retiro_desde ? substr($r->retiro_desde, 0, 120) : null,
                'entregar_en' => $r->deliver_hasta ? substr($r->deliver_hasta, 0, 130) : null, 'ulds' => $r->uld_numbers,
                'ingresada_en' => Normaliza::fechaUtc($r->checked_in_en), 'recibida_en' => Normaliza::fechaUtc($r->recibido_en), 'completada_en' => Normaliza::fechaUtc($r->completado_en),
                'facturada_en' => Normaliza::fechaUtc($r->billed_en), 'cerrada_en' => Normaliza::fechaUtc($r->cerrado_en), 'prueba_entrega_en' => Normaliza::fechaUtc($r->pod_en),
                'prueba_entrega_notas' => $r->pod_notas ? substr($r->pod_notas, 0, 255) : null, 'motivo_anulacion' => $r->borrado_en ? 'Borrada en la plataforma de referencia' : null,
                'estado_id' => $this->ctx->estado('alm_servicio_orden', $estado), 'origen_id' => $r->id_origen, 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('alm_servicio_ordenes', $filas, 100);
    }

    /** Servicios pedidos en cada orden. */
    private function items(): void
    {
        $ordenes = $this->ctx->mapaDe('alm_servicio_ordenes');
        $rep = $this->origenes('bodega_ordenes');
        $ya = $this->ctx->mapaDe('alm_servicio_items');
        $vistos = [];
        $filas = [];
        foreach (DB::table('bodega_ordenes_servicio_items')->orderBy('id')->get() as $r) {
            $oid = $ordenes[$rep[$r->padre_id] ?? ''] ?? null;
            $clave = ($rep[$r->padre_id] ?? '?') . ':' . ($r->origen_id ?: '#' . $r->id);
            if (isset($vistos[$clave])) {
                $clave .= '#' . $r->id;    // el volcado repite el mismo id de servicio en filas distintas: se conservan todas
            }
            $vistos[$clave] = true;
            if (isset($ya[$clave])) {
                continue;
            }
            if (! $oid) {
                $this->ctx->pendiente('alm_servicio_item', $clave, 'item_sin_orden', 'Servicio sin orden conciliada.');
                continue;
            }
            $filas[] = ['orden_id' => $oid, 'tipo' => substr((string) $r->tipo, 0, 30), 'metodo' => $r->method ? substr($r->method, 0, 20) : null, 'cantidad' => $r->cantidad, 'ubicacion' => $r->location ? substr($r->location, 0, 60) : null,
                'notas' => $r->notas, 'programado_en' => $r->scheduled_en, 'iniciado_en' => Normaliza::fechaUtc($r->started_en), 'completado_en' => Normaliza::fechaUtc($r->completado_en),
                'retiro_desde' => $r->retiro_desde ? substr($r->retiro_desde, 0, 120) : null, 'entregar_en' => $r->deliver_hasta ? substr($r->deliver_hasta, 0, 130) : null, 'orden_entrega_numero' => $r->do_numero ? substr($r->do_numero, 0, 30) : null,
                'estado_id' => $this->ctx->estado('alm_servicio_item', self::ITEM[$r->estado] ?? 'pendiente'), 'origen_id' => $clave, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_servicio_items', $filas, 200);
    }

    /** Guias: lineas de carga y AWB de desarmado de ULD. */
    private function awbs(): void
    {
        $ordenes = $this->ctx->mapaDe('alm_servicio_ordenes');
        $rep = $this->origenes('bodega_ordenes');
        $ya = $this->ctx->mapaDe('alm_servicio_awbs');
        $filas = [];
        $fuentes = [['carga', 'bodega_ordenes_cargo_lineas'], ['desarmado', 'bodega_ordenes_desarmado_awbs']];
        foreach ($fuentes as [$clase, $tabla]) {
            foreach (DB::table($tabla)->orderBy('id')->get() as $r) {
                $clave = "{$clase}:{$r->id}";
                if (isset($ya[$clave])) {
                    continue;
                }
                $oid = $ordenes[$rep[$r->padre_id] ?? ''] ?? null;
                if (! $oid) {
                    $this->ctx->pendiente('alm_servicio_awb', $clave, 'awb_sin_orden', 'Guia sin orden conciliada.');
                    continue;
                }
                $d = $clase === 'carga';
                $filas[] = ['orden_id' => $oid, 'clase' => $clase, 'awb_numero' => ($d ? $r->awb : $r->awb_numero) ? substr($d ? $r->awb : $r->awb_numero, 0, 40) : null, 'referencia' => $d && $r->reference ? substr($r->reference, 0, 60) : null,
                    'piezas' => $r->piezas, 'peso_kg' => $r->peso_kg, 'piezas_recibidas' => $d ? null : $r->recibido_piezas, 'peso_recibido_kg' => $d ? null : $r->recibido_peso_kg,
                    'confirmada' => $d ? false : (bool) $r->confirmed, 'nota' => $d ? $r->nota : null, 'estado_id' => $this->ctx->estado('alm_servicio_awb', 'activo'), 'origen_id' => $clave, 'created_at' => now(), 'updated_at' => now()];
            }
        }
        $this->ctx->insertar('alm_servicio_awbs', $filas, 200);
    }

    /** Inspecciones (sin correo del inspector ni fotos). */
    private function inspecciones(): void
    {
        $ordenes = $this->ctx->mapaDe('alm_servicio_ordenes');
        $items = $this->ctx->mapaDe('alm_servicio_items');
        $ya = $this->ctx->mapaDe('alm_servicio_inspecciones');
        $filas = [];
        foreach (DB::table('bodega_inspeccion_bitacoras')->orderBy('id')->get() as $r) {
            if (isset($ya[$r->id_origen])) {
                continue;
            }
            $oid = $ordenes[$r->so_id_origen ?? ''] ?? DB::table('alm_servicio_ordenes')->where('numero', $r->so_numero)->value('id');
            if (! $oid) {
                $this->ctx->pendiente('alm_servicio_inspeccion', $r->id_origen, 'inspeccion_sin_orden', 'Inspeccion sin orden conciliada.');
                continue;
            }
            $filas[] = ['orden_id' => $oid, 'item_id' => $items[($r->so_id_origen ?? '') . ':' . $r->servicio_item_id] ?? null, 'awb_numero' => $r->awb_numero ? substr($r->awb_numero, 0, 40) : null, 'metodo' => $r->method ? substr($r->method, 0, 20) : null,
                'piezas_inspeccionadas' => $r->piezas_inspected, 'piezas_total' => $r->piezas_total, 'resultado' => $r->resultado ? substr($r->resultado, 0, 20) : null, 'inspector' => $r->inspector_nombre ? substr($r->inspector_nombre, 0, 80) : null,
                'ccsf_numero' => $r->ccsf_numero ? substr($r->ccsf_numero, 0, 40) : null, 'inspeccionada_en' => Normaliza::fechaUtc($r->inspeccion_fecha), 'notas' => $r->notas,
                'estado_id' => $this->ctx->estado('alm_servicio_inspeccion', 'registrada'), 'origen_id' => $r->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_servicio_inspecciones', $filas, 100);
    }

    /** Documentos adjuntos (nombre y ruta). */
    private function documentos(): void
    {
        $ordenes = $this->ctx->mapaDe('alm_servicio_ordenes');
        $rep = $this->origenes('bodega_ordenes');
        $ya = $this->ctx->mapaDe('alm_servicio_documentos');
        $filas = [];
        foreach (DB::table('bodega_ordenes_documentos')->orderBy('id')->get() as $r) {
            $clave = ($rep[$r->padre_id] ?? '?') . ':' . ($r->origen_id ?: '#' . $r->id);
            $oid = $ordenes[$rep[$r->padre_id] ?? ''] ?? null;
            if (isset($ya[$clave])) {
                continue;
            }
            if (! $oid) {
                $this->ctx->pendiente('alm_servicio_documento', $clave, 'documento_sin_orden', 'Documento sin orden conciliada.');
                continue;
            }
            $filas[] = ['orden_id' => $oid, 'nombre_archivo' => substr((string) $r->nombre_archivo, 0, 160), 'ruta' => $r->almacenaje_path ? substr($r->almacenaje_path, 0, 200) : null,
                'subido_en' => Normaliza::fechaUtc($r->subido_en), 'estado_id' => $this->ctx->estado('alm_servicio_documento', 'activo'), 'origen_id' => substr($clave, 0, 60), 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_servicio_documentos', $filas, 100);
    }

    /** Ordenes de entrega con los hitos de su seguimiento (sin GPS ni datos del chofer). */
    private function entregas(): void
    {
        $ordenes = $this->ctx->mapaDe('alm_servicio_ordenes');
        $ya = $this->ctx->mapaDe('alm_servicio_entregas');
        $numeros = DB::table('alm_servicio_entregas')->pluck('id', 'numero');
        $seg = DB::table('bodega_entrega_seguimiento')->get()->keyBy('id');
        $filas = [];
        foreach (DB::table('bodega_entrega_ordenes')->orderBy('id')->get() as $r) {
            if (isset($ya[$r->id_origen])) {
                continue;
            }
            $oid = $ordenes[$r->so_id_origen ?? ''] ?? DB::table('alm_servicio_ordenes')->where('numero', $r->so_numero)->value('id');
            $numero = trim((string) $r->do_numero);
            if (! $oid || $numero === '' || isset($numeros[$numero]) || ! trim((string) $r->cliente_nombre)) {
                $this->ctx->pendiente('alm_servicio_entrega', $r->id_origen, 'entrega_sin_orden_numero_o_repetida', "Entrega {$numero} sin orden, sin numero o repetida.");
                continue;
            }
            $numeros[$numero] = true;
            $s = $r->seguimiento_id ? ($seg[$r->seguimiento_id] ?? null) : null;
            $filas[] = ['numero' => substr($numero, 0, 30), 'orden_id' => $oid, 'cliente_id' => $this->cliente(trim($r->cliente_nombre)), 'empresa_transporte_id' => EmpresaTransporte::buscarOCrear($r->trucking_empresa)?->id,
                'awb_numero' => $r->awb_numero ? substr($r->awb_numero, 0, 40) : null, 'piezas' => $r->total_piezas ?? $r->piezas, 'peso_kg' => $r->total_peso ?? $r->peso, 'bup_cantidad' => $r->bup_cantidad,
                'transporte_tipo' => $r->transport_tipo ? substr($r->transport_tipo, 0, 20) : null, 'retiro_desde' => $r->retiro_desde ? substr($r->retiro_desde, 0, 120) : null, 'entregar_en' => $r->deliver_hasta ? substr($r->deliver_hasta, 0, 130) : null,
                'ulds' => $r->uld_numbers, 'metodo_custodia' => $r->custody_method ? substr($r->custody_method, 0, 24) : null, 'sello_numero' => $r->seal_numero ? substr($r->seal_numero, 0, 40) : null,
                'aceptada_en' => Normaliza::fechaUtc($s->hitos_accepted_timestamp ?? null), 'en_retiro_en' => Normaliza::fechaUtc($s->hitos_en_retiro_timestamp ?? null), 'cargada_en' => Normaliza::fechaUtc($s->hitos_loaded_timestamp ?? null),
                'entregada_en' => Normaliza::fechaUtc($s->hitos_delivered_timestamp ?? $r->delivered_en), 'notas_entrega' => $s->entrega_notas ?? null,
                'estado_id' => $this->ctx->estado('alm_servicio_entrega', self::ENTREGA[$r->estado] ?? 'activa'), 'origen_id' => $r->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_servicio_entregas', $filas, 100);
    }
}
