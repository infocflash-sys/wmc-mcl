<?php

namespace App\Modulos\Maestros\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** EMBARCADOR O CONSIGNATARIO de un cliente (quien envia / quien recibe en sus guias). Sin cliente = catalogo general. Se inactiva, no se borra. */
class ClienteParte extends Model
{
    use Auditable, SinBorrado;

    public const TIPOS = ['shipper' => 'Embarcador', 'consignee' => 'Consignatario'];

    protected $table = 'cliente_partes';
    protected string $entidadEstados = 'cliente_parte';
    protected $fillable = ['cliente_id', 'tipo', 'nombre', 'nombre_corto', 'direccion', 'ciudad', 'provincia_estado', 'codigo_postal', 'pais', 'notificar_a', 'circuito', 'estado_id', 'origen_id'];

    /** Cliente dueno de la parte (nulo en el catalogo general). */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }
}
