<?php

namespace App\Modulos\CuentaCorriente\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** ENVIO de una alerta (bitacora): cuando corrio, a cuantos clientes y destinatarios aviso y el resultado (enviado, sin coincidencias o error). */
class AlertaEnvio extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'cc_alertas_envios';
    protected string $entidadEstados = 'cc_alerta_envio';
    protected $fillable = ['regla_id', 'ejecutado_en', 'manual', 'clientes', 'destinatarios', 'importe', 'detalle', 'estado_id'];

    /** Conversiones. */
    protected function casts(): array
    {
        return ['ejecutado_en' => 'datetime', 'manual' => 'boolean'];
    }

    /** Regla que lo genero. */
    public function regla(): BelongsTo
    {
        return $this->belongsTo(AlertaRegla::class, 'regla_id');
    }

    /** Clientes incluidos en el aviso. */
    public function incluidos(): HasMany
    {
        return $this->hasMany(AlertaEnvioCliente::class, 'envio_id');
    }
}
