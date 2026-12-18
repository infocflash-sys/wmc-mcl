<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use App\Nucleo\Estados\Estado;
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
    use Auditable, SinBorrado, \App\Nucleo\Concerns\LimitadoPorCliente;

    protected $table = 'aereo_bultos';
    protected string $entidadEstados = 'bulto';

    protected $fillable = ['recepcion_id', 'numero_pieza', 'codigo_barras', 'peso_kg', 'peso_original', 'peso_unidad', 'largo_cm', 'ancho_cm', 'alto_cm', 'largo_original', 'ancho_original', 'alto_original', 'medida_unidad', 'tipo_embalaje', 'estado_id'];

    protected static function booted(): void
    {
        // No se pueden agregar bultos a una recepcion ya cerrada o cancelada.
        static::creating(function (Bulto $bulto) {
            $recepcion = Recepcion::find($bulto->recepcion_id);
            if ($recepcion && ! $recepcion->admiteBultos()) {
                throw new OperacionNoPermitida('La recepcion ya no admite bultos (esta completa, forzada o cancelada).');
            }
            if ($recepcion) {
                $guia = $recepcion->guia;
                $delaGuia = fn () => Bulto::whereHas('recepcion', fn ($q) => $q->where('guia_id', $guia->id))
                    ->where('estado_id', Estado::idDe('bulto', 'recibido'));

                // CORRIGE: la referencia aceptaba mas bultos que las piezas declaradas y numeros de pieza repetidos.
                if ($guia->piezas_declaradas > 0 && $delaGuia()->count() >= $guia->piezas_declaradas) {
                    throw new OperacionNoPermitida("La guia ya tiene recibidas las {$guia->piezas_declaradas} piezas declaradas: corrija las piezas declaradas o anule un bulto.");
                }
                if ($delaGuia()->where('numero_pieza', $bulto->numero_pieza)->exists()) {
                    throw new OperacionNoPermitida("La pieza {$bulto->numero_pieza} ya fue recibida para esta guia.");
                }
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

    /** AISLAMIENTO POR CLIENTE (ver LimitadoPorCliente): como se llega desde este modelo hasta el cliente. */
    public function restringirACliente(\Illuminate\Database\Eloquent\Builder $consulta, int $clienteId): void
    {
        $consulta->whereHas('recepcion', fn ($r) => $r->withoutGlobalScopes()->whereHas('guia', fn ($g) => $g->withoutGlobalScopes()->whereHas('booking', fn ($b) => $b->withoutGlobalScopes()->where('cliente_id', $clienteId))));
    }
}
