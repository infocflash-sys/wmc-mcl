<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bulto escaneado en una recepcion. Estados: recibido -> anulado (final, con motivo).
 *
 * CORRIGE: la referencia BORRABA bultos (quedaba solo una marca "piece_deleted" dentro de la guia).
 * Aqui un bulto nunca se borra: se anula con motivo y la guia recalcula lo recibido.
 */
class Bulto extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_bultos';
    protected string $entidadEstados = 'bulto';

    protected $fillable = ['recepcion_id', 'numero_pieza', 'codigo_barras', 'peso_kg', 'largo_cm', 'ancho_cm', 'alto_cm', 'tipo_embalaje', 'estado_id'];

    protected static function booted(): void
    {
        // No se pueden agregar bultos a una recepcion ya cerrada o cancelada.
        static::creating(function (Bulto $bulto) {
            $recepcion = Recepcion::find($bulto->recepcion_id);
            if ($recepcion && ! $recepcion->admiteBultos()) {
                throw new OperacionNoPermitida('La recepcion ya no admite bultos (esta completa, forzada o cancelada).');
            }
        });

        // Al registrar un bulto, la recepcion y la guia actualizan su estado.
        static::created(fn (Bulto $bulto) => $bulto->recepcion->alRegistrarBulto());
    }

    public function recepcion(): BelongsTo
    {
        return $this->belongsTo(Recepcion::class, 'recepcion_id');
    }

    /** Anula el bulto (exige motivo) y recalcula lo recibido de la guia. */
    public function anular(string $motivo): void
    {
        $this->cambiarEstado('anulado', $motivo);
        $this->recepcion->guia->sincronizarRecepcion();
    }
}
