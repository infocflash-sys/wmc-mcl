<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Documentos\TieneDocumentos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * MANIFIESTO de bolsas de una guia (ecommerce): la lista de bolsas (codigo, paquetes, kg) que el cliente sube en Excel.
 * Cada guia puede tener varias versiones; solo la ultima esta "vigente" y las anteriores quedan "reemplazado" (nunca se borran).
 * El archivo original se conserva en `documentos` (tipo `manifiesto_excel`).
 */
class Manifiesto extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente, TieneDocumentos;

    protected $table = 'aereo_manifiestos';
    protected string $entidadEstados = 'manifiesto';

    protected $fillable = ['guia_id', 'version', 'archivo_nombre', 'subido_por', 'subido_en', 'total_bolsas', 'total_paquetes', 'total_kg', 'coincide_piezas', 'estado_id'];

    /** Conversiones: la coincidencia con las piezas de la guia es verdadero/falso y la fecha de subida fecha-hora. */
    protected function casts(): array
    {
        return ['coincide_piezas' => 'boolean', 'subido_en' => 'datetime'];
    }

    /** Guia a la que pertenece. */
    public function guia(): BelongsTo
    {
        return $this->belongsTo(Guia::class, 'guia_id');
    }

    /** Bolsas del manifiesto. */
    public function bolsas(): HasMany
    {
        return $this->hasMany(ManifiestoBolsa::class, 'manifiesto_id');
    }

    /** Splits (sesiones de control) abiertos sobre este manifiesto. */
    public function splits(): HasMany
    {
        return $this->hasMany(Split::class, 'manifiesto_id');
    }

    /** AISLAMIENTO POR CLIENTE: se llega al cliente por la guia y su booking. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->whereHas('guia', fn ($g) => $g->withoutGlobalScopes()->whereHas('booking', fn ($b) => $b->withoutGlobalScopes()->where('cliente_id', $clienteId)));
    }
}
