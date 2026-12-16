<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** LINEA de una factura K9 (fecha, horas, tarifa y monto). Estado: vigente. */
class K9FacturaLinea extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_k9_factura_lineas';
    protected string $entidadEstados = 'k9_factura_linea';

    protected $fillable = ['factura_id', 'numero_linea', 'fecha', 'tipo', 'descripcion', 'cantidad_horas', 'tarifa', 'monto', 'estado_id'];

    /** Conversion: fecha de la linea. */
    protected function casts(): array
    {
        return ["fecha" => "date"];
    }
}
