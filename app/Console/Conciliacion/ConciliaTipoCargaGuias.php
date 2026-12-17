<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * TIPO DE CARGA DE LAS GUIAS (LOOSE / BUP): en la produccion de MCL cada linea del booking lleva su tipo de carga y de ahi salen los
 * cargos. Aqui se toma el dato tal cual lo uso la produccion en los cargos ya generados (`fact_cargos.cargo_tipo`), enlazando cada
 * cargo con su guia por booking + AWB. Solo completa las guias que no tienen tipo; no pisa un valor existente.
 */
class ConciliaTipoCargaGuias
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Completa `aereo_guias.tipo_carga` desde los cargos reales. */
    public function ejecutar(): void
    {
        $n = DB::update("
            update aereo_guias g
            join (
                select concat(substring_index(f.facturacion_unidad_id_origen, '__', 1), ':', regexp_replace(if(coalesce(f.awb_2nd_leg, '') <> '', f.awb_2nd_leg, f.awb_1st_leg), '[^0-9]', '')) as clave, min(f.cargo_tipo) as tipo
                from fact_cargos f where f.fuente = 'auto' and f.scope = 'awb' and f.cargo_tipo in ('LOOSE', 'BUP') group by 1 having count(distinct f.cargo_tipo) = 1
            ) x on x.clave = g.origen_id
            set g.tipo_carga = x.tipo where g.tipo_carga is null");
        $this->ctx->contar('aereo_guias', "tipo_carga_completado:{$n}");
    }
}
