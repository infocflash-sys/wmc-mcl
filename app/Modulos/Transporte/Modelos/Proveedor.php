<?php

namespace App\Modulos\Transporte\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** PROVEEDOR DE TRANSPORTE: COT, GEO o 'lo trae el cliente' (no cobra). Los alias son los textos con que lo escriben en la carga. */
class Proveedor extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'trp_proveedores';
    protected string $entidadEstados = 'trp_proveedor';
    protected $fillable = ['codigo', 'nombre', 'cobra', 'retiro_por_defecto', 'estado_id', 'origen_id'];

    /** Conversiones de banderas. */
    protected function casts(): array
    {
        return ['cobra' => 'boolean', 'retiro_por_defecto' => 'boolean'];
    }

    /** Textos con que se lo nombra en las cargas. */
    public function alias(): HasMany
    {
        return $this->hasMany(ProveedorAlias::class, 'proveedor_id');
    }
}
