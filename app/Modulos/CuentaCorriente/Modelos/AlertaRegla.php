<?php

namespace App\Modulos\CuentaCorriente\Modelos;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** REGLA DE ALERTA DE SALDOS: condicion + umbral + alcance + frecuencia + informacion a enviar. Se pausa, no se borra. */
class AlertaRegla extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'cc_alertas_reglas';
    protected string $entidadEstados = 'cc_alerta_regla';
    protected $fillable = ['nombre', 'condicion', 'umbral', 'cliente_id', 'frecuencia', 'dias_semana', 'dia_mes', 'hora', 'reaviso_dias', 'solo_si_hay', 'adjuntar_excel', 'ultimo_envio_en', 'estado_id'];

    /** Conversiones de banderas y fechas. */
    protected function casts(): array
    {
        return ['solo_si_hay' => 'boolean', 'adjuntar_excel' => 'boolean', 'ultimo_envio_en' => 'datetime'];
    }

    /** Cliente al que se limita la regla (vacio = todos). */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withoutGlobalScopes();
    }

    /** Destinatarios (activos e inactivos). */
    public function destinatarios(): HasMany
    {
        return $this->hasMany(AlertaDestinatario::class, 'regla_id');
    }

    /** Bitacora de envios, el mas reciente primero. */
    public function envios(): HasMany
    {
        return $this->hasMany(AlertaEnvio::class, 'regla_id')->latest('ejecutado_en');
    }
}
