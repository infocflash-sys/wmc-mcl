<?php

namespace App\Modulos\CuentaCorriente\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** DESTINATARIO de una alerta (mail). Quitarlo = pasarlo a inactivo. */
class AlertaDestinatario extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'cc_alertas_destinatarios';
    protected string $entidadEstados = 'cc_alerta_destinatario';
    protected $fillable = ['regla_id', 'email', 'nombre', 'estado_id'];
}
