<?php

namespace App\Modulos\Transporte\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** ALIAS DE PROVEEDOR: un texto con que se escribe el proveedor en las cargas (para reconocerlo sin duplicar). */
class ProveedorAlias extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'trp_proveedor_alias';
    protected string $entidadEstados = 'trp_alias';
    protected $fillable = ['proveedor_id', 'alias', 'estado_id', 'origen_id'];

    /** Proveedor de transporte. */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }
}
