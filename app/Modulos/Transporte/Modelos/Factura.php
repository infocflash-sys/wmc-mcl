<?php

namespace App\Modulos\Transporte\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** FACTURA DE PROVEEDOR DE TRANSPORTE: cabecera con total y suma de lineas. A revisar -> sin dudas -> confirmada; anulada con motivo (nunca se borra). */
class Factura extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'trp_facturas';
    protected string $entidadEstados = 'trp_factura';
    protected $fillable = ['numero', 'proveedor_id', 'tipo_doc', 'fecha', 'vence', 'total', 'suma_lineas', 'lineas_con_dudas', 'motivo_anulacion', 'duplicada_de_id', 'reemplaza_a_id', 'estado_id', 'origen_id'];

    /** Fechas. */
    protected function casts(): array
    {
        return ['fecha' => 'date', 'vence' => 'date'];
    }

    /** Proveedor de transporte. */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    /** Factura original de la que esta es repetida. */
    public function duplicadaDe(): BelongsTo
    {
        return $this->belongsTo(Factura::class, 'duplicada_de_id');
    }

    /** Lineas de la factura. */
    public function lineas(): HasMany
    {
        return $this->hasMany(FacturaLinea::class, 'factura_id')->orderBy('n');
    }
}
