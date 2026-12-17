<?php

namespace App\Modulos\Transporte\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** LINEA DE FACTURA DE TRANSPORTE: concepto, cantidad, tarifa y monto. */
class FacturaLinea extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'trp_factura_lineas';
    protected string $entidadEstados = 'trp_factura_linea';
    protected $fillable = ['factura_id', 'n', 'tipo', 'descripcion', 'cantidad', 'tarifa', 'monto', 'fecha', 'unidades', 'estado_id', 'origen_id'];

    /** Fecha. */
    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    /** Factura a la que pertenece. */
    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class, 'factura_id');
    }
}
