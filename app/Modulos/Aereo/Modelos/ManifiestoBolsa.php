<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** BOLSA de un manifiesto: su codigo (el que se escanea), los paquetes que trae y su peso. Siempre vigente; se reemplaza con el manifiesto entero. */
class ManifiestoBolsa extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_manifiesto_bolsas';
    protected string $entidadEstados = 'manifiesto_bolsa';

    protected $fillable = ['manifiesto_id', 'codigo', 'paquetes', 'kg', 'estado_id'];

    /** Manifiesto al que pertenece. */
    public function manifiesto(): BelongsTo
    {
        return $this->belongsTo(Manifiesto::class, 'manifiesto_id');
    }
}
