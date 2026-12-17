<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Registro de la alerta de almacenaje enviada por recibo (tramos ya avisados y cantidad de envios). */
class Alerta extends Model
{
    use Auditable, SinBorrado, \App\Nucleo\Concerns\LimitadoPorCliente;

    protected $table = 'alm_alertas';
    protected string $entidadEstados = 'alm_alerta';
    protected $fillable = ['recibo_id', 'cliente_id', 'pais', 'po_numero', 'tramos_enviados', 'primer_envio_en', 'ultimo_envio_en', 'cantidad_envios', 'destinatarios_cantidad', 'estado_id'];

    /** Conversiones de tipos. */
    protected function casts(): array
    {
        return ['primer_envio_en' => 'datetime', 'ultimo_envio_en' => 'datetime'];
    }

    /** Recibo avisado. */
    public function recibo(): BelongsTo
    {
        return $this->belongsTo(Recibo::class, 'recibo_id')->withoutGlobalScopes();
    }

    /** Cliente avisado. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(\App\Modulos\Maestros\Modelos\Cliente::class, 'cliente_id');
    }

    /** El cliente externo solo ve lo suyo. */
    public function restringirACliente(\Illuminate\Database\Eloquent\Builder $consulta, int $clienteId): void
    {
        $consulta->where($this->getTable() . '.cliente_id', $clienteId);
    }
}
