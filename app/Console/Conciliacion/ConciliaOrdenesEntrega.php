<?php

namespace App\Console\Conciliacion;

use App\Modulos\Maestros\Modelos\EmpresaTransporte;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE ORDENES DE ENTREGA (DO) Y SEGUIMIENTO DEL CAMION: pasa `transp_entrega_ordenes` (+ sus guias y la lista de ULD
 * cargadas) y `transp_entrega_seguimiento` a las tablas relacionales. Un numero de DO repetido, o un seguimiento cuyo DO no existe
 * (39 % en la referencia, apuntan a DO de AV o borrados), quedan en pendientes. NO se copian chofer (nombre, PIN, patente) ni GPS.
 */
class ConciliaOrdenesEntrega
{
    private const CUSTODIA = ['seal' => 'sello', 'escort' => 'escolta', 'locked_vehicle' => 'vehiculo_cerrado'];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Ordenes, luego guias y ULD, luego seguimientos. */
    public function ejecutar(): void
    {
        $this->ordenes();
        $this->detalle();
        $this->seguimientos();
    }

    /** Cabeceras de las ordenes. */
    private function ordenes(): void
    {
        $existentes = $this->ctx->mapaDe('aereo_ordenes_entrega');
        $numeros = DB::table('aereo_ordenes_entrega')->pluck('id', 'numero');
        $filas = [];
        foreach (DB::table('transp_entrega_ordenes')->orderBy('id')->get() as $o) {
            if (isset($existentes[$o->id_origen])) {
                $this->ctx->contar('aereo_ordenes_entrega', 'ya_existian');
                continue;
            }
            $numero = trim((string) $o->do_numero);
            if ($numero === '' || isset($numeros[$numero])) {
                $this->ctx->pendiente('orden_entrega', $o->id_origen, 'do_numero_repetido_o_vacio', "DO {$numero} repetida o sin numero.");
                continue;
            }
            $numeros[$numero] = true;
            $filas[] = [
                'numero' => substr($numero, 0, 30), 'metodo_custodia' => self::CUSTODIA[$o->custody_method] ?? 'sello', 'sello_numero' => $o->seal_numero ?: null, 'escolta_nombre' => $o->escort_nombre ?: null,
                'empresa_transporte_id' => EmpresaTransporte::buscarOCrear($o->trucking_empresa)?->id, 'agente_mcl' => $o->mcl_agente ?: null, 'aceptado_para' => $o->accepted_for ?: null,
                'tipo_screening_ccsf' => $o->ccsf_screening_tipo ?: null, 'origen' => $o->origen ?: null, 'fecha' => Normaliza::fechaUtc($o->fecha ?: $o->creado_en),
                'estado_id' => $this->ctx->estado('orden_entrega', $o->estado === 'dispatched' ? 'despachada' : 'borrador'), 'origen_id' => $o->id_origen, 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('aereo_ordenes_entrega', $filas, 300);
    }

    /** Guias (por AWB) y ULD (por numero) de cada orden. */
    private function detalle(): void
    {
        $ordenes = $this->ctx->mapaDe('aereo_ordenes_entrega');
        $guiaPorAwb = DB::table('aereo_guias')->orderBy('id')->pluck('id', 'awb_normalizado');
        $uldPorNumero = DB::table('aereo_ulds')->orderBy('id')->pluck('id', 'numero');
        $yaG = DB::table('aereo_orden_entrega_guias')->pluck('origen_id')->flip();
        $yaU = DB::table('aereo_orden_entrega_ulds')->pluck('origen_id')->flip();
        $activa = fn ($e) => $this->ctx->estado($e, 'activa');
        $guias = [];
        foreach (DB::table('transp_entrega_ordenes_awb_entries as e')->join('transp_entrega_ordenes as o', 'o.id', '=', 'e.padre_id')->get(['e.id', 'o.id_origen', 'e.awb_numero', 'e.piezas', 'e.peso', 'e.destino', 'e.aerolinea', 'e.vuelo_numero']) as $e) {
            $ordenId = $ordenes[$e->id_origen] ?? null;
            $awb = preg_replace('/\D/', '', (string) $e->awb_numero);
            $clave = substr($e->id_origen . '|' . $awb, 0, 60);
            if (! $ordenId || $awb === '' || isset($yaG[$clave])) {
                $ordenId ? $this->ctx->contar('aereo_orden_entrega_guias', 'ya_existian_o_repetidas') : $this->ctx->pendiente('orden_entrega_guia', (string) $e->id, 'do_guia_sin_orden', 'La orden de la guia no se concilio.');
                continue;
            }
            $yaG[$clave] = true;
            $guias[] = ['orden_entrega_id' => $ordenId, 'guia_id' => $guiaPorAwb[$awb] ?? null, 'awb' => $awb, 'piezas' => $e->piezas, 'peso_kg' => $e->peso, 'destino' => $e->destino ? substr($e->destino, 0, 10) : null,
                'aerolinea' => $e->aerolinea ? substr($e->aerolinea, 0, 60) : null, 'vuelo_numero' => $e->vuelo_numero ? substr($e->vuelo_numero, 0, 20) : null, 'estado_id' => $activa('orden_entrega_guia'), 'origen_id' => $clave, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('aereo_orden_entrega_guias', $guias, 500);
        $ulds = [];
        foreach (DB::table('transp_entrega_ordenes')->whereNotNull('ulds_loaded')->get(['id_origen', 'ulds_loaded']) as $o) {
            $ordenId = $ordenes[$o->id_origen] ?? null;
            foreach (array_unique((array) json_decode((string) $o->ulds_loaded, true)) as $n) {
                $numero = strtoupper(trim((string) $n));
                $clave = substr($o->id_origen . '|' . $numero, 0, 60);
                if (! $ordenId || $numero === '' || isset($yaU[$clave])) {
                    continue;
                }
                $yaU[$clave] = true;
                $ulds[] = ['orden_entrega_id' => $ordenId, 'uld_numero' => substr($numero, 0, 30), 'uld_id' => $uldPorNumero[$numero] ?? null, 'estado_id' => $activa('orden_entrega_uld'), 'origen_id' => $clave, 'created_at' => now(), 'updated_at' => now()];
            }
        }
        $this->ctx->insertar('aereo_orden_entrega_ulds', $ulds, 500);
    }

    /** Seguimientos de camion cuya DO se concilio (uno por DO). */
    private function seguimientos(): void
    {
        $ordenes = $this->ctx->mapaDe('aereo_ordenes_entrega');
        $existentes = $this->ctx->mapaDe('aereo_entregas_seguimiento');
        $conSeguimiento = DB::table('aereo_entregas_seguimiento')->pluck('orden_entrega_id')->flip();
        $estados = ['completed' => 'completado', 'in_progress' => 'en_curso'];
        $filas = [];
        foreach (DB::table('transp_entrega_seguimiento')->orderBy('id')->get() as $s) {
            if (isset($existentes[$s->id_origen])) {
                continue;
            }
            $ordenId = $ordenes[$s->do_id_origen] ?? null;
            if (! $ordenId || isset($conSeguimiento[$ordenId])) {
                $this->ctx->pendiente('entrega_seguimiento', $s->id_origen, $ordenId ? 'seguimiento_repetido' : 'seguimiento_sin_do', 'El seguimiento apunta a una DO que no existe en la referencia (o ya tiene otro seguimiento).');
                continue;
            }
            $conSeguimiento[$ordenId] = true;
            $f = fn ($c) => Normaliza::fechaUtc($s->{$c});
            $filas[] = ['orden_entrega_id' => $ordenId, 'aerolinea' => $s->aerolinea ? substr($s->aerolinea, 0, 60) : null, 'llegada_mcl_en' => $f('hitos_llegada_mcl_timestamp'), 'camion_cargado_en' => $f('hitos_camion_loaded_timestamp'),
                'llegada_aerolinea_en' => $f('hitos_llegada_aerolinea_timestamp'), 'puerta_asignada_en' => $f('hitos_gate_assigned_timestamp'), 'descarga_inicio_en' => $f('hitos_unload_inicio_timestamp'), 'descarga_fin_en' => $f('hitos_unload_fin_timestamp'),
                'estado_id' => $this->ctx->estado('entrega_seguimiento', $estados[$s->estado] ?? 'pendiente'), 'origen_id' => $s->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('aereo_entregas_seguimiento', $filas, 300);
    }
}
