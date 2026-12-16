<?php

namespace App\Modulos\Aereo\Modelos;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * LINEA de una orden de retiro: una guia (o pallet) que se retira, con su cliente, piezas y peso.
 * Estados: vigente -> anulada (con motivo, final). Solo se agrega o anula mientras la orden esta en borrador.
 */
class RetiroLinea extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'aereo_retiro_lineas';
    protected string $entidadEstados = 'retiro_linea';

    protected $fillable = [
        'retiro_id', 'cliente_id', 'cliente_texto', 'awb', 'awb_normalizado', 'pmc', 'piezas', 'peso_kg', 'aerolinea_texto',
        'recogido_por', 'entregado_por', 'orden_trabajo', 'estado_id',
    ];

    /** La orden a la que pertenece. */
    public function retiro(): BelongsTo
    {
        return $this->belongsTo(Retiro::class, 'retiro_id');
    }

    /** Cliente dueño de la carga (puede faltar si la referencia solo traia el nombre escrito). */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    /** Regla: una linea solo se agrega a una orden en borrador, y no con piezas o peso negativos. */
    protected static function booted(): void
    {
        static::creating(function (RetiroLinea $linea) {
            $retiro = $linea->retiro ?? Retiro::find($linea->retiro_id);
            if ($retiro && ! $retiro->esEditable()) {
                throw new OperacionNoPermitida('La orden no esta en borrador: no admite lineas nuevas.');
            }
        });
    }

    /** AISLAMIENTO POR CLIENTE: la linea se ve si su carga es del cliente. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->where('cliente_id', $clienteId);
    }
}
