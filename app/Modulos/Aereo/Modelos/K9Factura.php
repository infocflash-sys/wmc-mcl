<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** FACTURA del proveedor K9 por el servicio (solo lectura). Estados: vigente -> anulada. */
class K9Factura extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_k9_facturas';
    protected string $entidadEstados = 'k9_factura';

    protected $fillable = ['numero', 'cliente', 'fecha', 'periodo_desde', 'periodo_hasta', 'total', 'resultado_lectura', 'archivo_nombre', 'estado_id'];

    /** Conversiones: fechas y total. */
    protected function casts(): array
    {
        return ["fecha" => "date", "periodo_desde" => "date", "periodo_hasta" => "date", "total" => "decimal:2"];
    }

    /** Lineas de la factura, en orden. */
    public function lineas(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(K9FacturaLinea::class, "factura_id")->orderBy("numero_linea");
    }
}
