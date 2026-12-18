<?php

namespace App\Modulos\CuentaCorriente\Modelos;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** RECIBO DE COBRANZA: comprobante de pago de un cliente, con medios de pago e imputaciones a facturas. Se anula con motivo, no se borra. */
class Recibo extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'cc_recibos';
    protected string $entidadEstados = 'cc_recibo';
    protected $fillable = ['numero', 'cliente_id', 'fecha', 'total', 'moneda', 'observaciones', 'motivo_anulacion', 'estado_id'];

    /** Fecha del recibo. */
    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    /** Un usuario externo solo ve los recibos de su cliente. */
    public function restringirACliente(Builder $q, int $clienteId): void
    {
        $q->where($this->getTable() . '.cliente_id', $clienteId);
    }

    /** Cliente que paga. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withoutGlobalScopes();
    }

    /** Medios de pago del recibo. */
    public function pagos(): HasMany
    {
        return $this->hasMany(ReciboPago::class, 'recibo_id');
    }

    /** Facturas a las que se imputo. */
    public function imputaciones(): HasMany
    {
        return $this->hasMany(ReciboImputacion::class, 'recibo_id');
    }

    /** Importe que no se imputo a ninguna factura (pago a cuenta). */
    public function aCuenta(): float
    {
        return round((float) $this->total - (float) $this->imputaciones->sum('monto'), 4);
    }
}
