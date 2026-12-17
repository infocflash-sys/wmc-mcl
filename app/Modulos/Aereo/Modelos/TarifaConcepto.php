<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** CONCEPTO DE TARIFA: lo que MCL cobra (handling, screening, pickup...), su unidad, precio de lista y minimo. Estados: activo, inactivo (con motivo). */
class TarifaConcepto extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'tarifa_conceptos';
    protected string $entidadEstados = 'tarifa_concepto';

    /** Unidades de cobro admitidas, con su nombre para pantalla. */
    public const UNIDADES = ['por_kg' => 'por kg', 'por_awb' => 'por AWB', 'por_pallet' => 'por pallet', 'por_uld' => 'por ULD', 'plano' => 'monto fijo', 'por_hora' => 'por hora', 'por_caja' => 'por caja', 'por_unidad_excedida' => 'por unidad excedida'];

    protected $fillable = ['codigo', 'nombre', 'categoria', 'unidad', 'aplica_a', 'regla_cantidad', 'nombre_en_cargo', 'agrupa_en', 'precedencia', 'en_av', 'emite_en_cero', 'tarifa_lista', 'cargo_minimo', 'moneda', 'estado_id'];
}
