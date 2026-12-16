<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** TIPO de ULD (catalogo): codigo IATA, cubierta (MD/LD), tara y peso maximo. Estados: activo, inactivo. */
class UldTipo extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_uld_tipos';
    protected string $entidadEstados = 'uld_tipo';

    protected $fillable = ['codigo', 'cubierta', 'peso_maximo_kg', 'tara_kg', 'estado_id'];

    /** Texto para listas: "PMC (MD) · max 4500 kg". */
    public function etiqueta(): string
    {
        return "{$this->codigo} ({$this->cubierta}) · máx. {$this->peso_maximo_kg} kg";
    }
}
