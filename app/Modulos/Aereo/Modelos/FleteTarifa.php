<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** TARIFA DE FLETE AEREO por aerolinea + destino + tipo de aeronave + tipo de carga. Estados: activa -> inactiva. */
class FleteTarifa extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_flete_tarifas';
    protected string $entidadEstados = 'flete_tarifa';

    protected $fillable = ['aerolinea_texto', 'destino_aeropuerto_id', 'tipo_aeronave', 'tipo_carga', 'tarifa_kg', 'combustible_kg', 'all_in_kg', 'premium_kg', 'minimo_awb', 'estado_id'];

    /** Vigencias semanales (periodos) registradas sobre esta tarifa; todavia no se usan al cobrar (regla sin confirmar). */
    public function periodos(): HasMany
    {
        return $this->hasMany(FleteTarifaPeriodo::class, 'flete_tarifa_id');
    }

    /** Tarifas propias de clientes sobre esta. */
    public function deClientes(): HasMany
    {
        return $this->hasMany(FleteTarifaCliente::class, 'flete_tarifa_id');
    }
}
