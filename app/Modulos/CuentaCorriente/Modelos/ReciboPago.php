<?php

namespace App\Modulos\CuentaCorriente\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** MEDIO DE PAGO de un recibo (transferencia, cheque, efectivo u otro) con su referencia. Hereda el estado del recibo al anularse. */
class ReciboPago extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'cc_recibo_pagos';
    protected string $entidadEstados = 'cc_recibo_pago';
    protected $fillable = ['recibo_id', 'medio', 'monto', 'referencia', 'estado_id'];
}
