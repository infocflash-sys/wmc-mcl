<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** PIEZA leida al cargar el contenedor (numero de pieza, PO y momento de carga). Estado: cargada. */
class DespachoPieza extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_despacho_piezas';
    protected string $entidadEstados = 'alm_despacho_pieza';

    protected $fillable = ['despacho_id', 'recibo_id', 'pieza_numero', 'po_numero', 'cargada_en', 'estado_id'];
}
