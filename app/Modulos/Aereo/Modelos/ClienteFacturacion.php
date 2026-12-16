<?php

namespace App\Modulos\Aereo\Modelos;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** DATOS DE FACTURACION de un cliente: razon social, cuenta, condicion de pago, si genera cargos solos y sobre que peso se cobra. Uno por cliente. */
class ClienteFacturacion extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'clientes_facturacion';
    protected string $entidadEstados = 'cliente_facturacion';

    protected $fillable = ['cliente_id', 'razon_social', 'id_fiscal', 'numero_cuenta', 'direccion_facturacion', 'condicion_pago_dias', 'condicion_pago_texto', 'cargos_automaticos', 'base_peso', 'estado_id'];

    /** Conversion: la bandera de cargos automaticos es verdadero/falso. */
    protected function casts(): array
    {
        return ['cargos_automaticos' => 'boolean'];
    }

    /** Cliente al que pertenece. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }
}
