<?php

namespace App\Modulos\CuentaCorriente\Modelos;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** CLIENTE INCLUIDO en un envio de alerta, con el valor que disparo la regla. Sirve para no repetir avisos (reaviso). */
class AlertaEnvioCliente extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'cc_alertas_envio_clientes';
    protected string $entidadEstados = 'cc_alerta_envio_cliente';
    protected $fillable = ['envio_id', 'cliente_id', 'valor', 'estado_id'];

    /** Envio al que pertenece. */
    public function envio(): BelongsTo
    {
        return $this->belongsTo(AlertaEnvio::class, 'envio_id');
    }

    /** Cliente avisado. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withoutGlobalScopes();
    }
}
