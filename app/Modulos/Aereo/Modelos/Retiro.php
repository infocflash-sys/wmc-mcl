<?php

namespace App\Modulos\Aereo\Modelos;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ORDEN DE RETIRO (PU): MCL envia a una empresa de transporte a retirar carga en la bodega de una aerolinea o handler y
 * llevarla a su bodega. Estados: borrador -> completo (reabrir con motivo) y cancelado (con motivo, final).
 * Es un documento INTERNO de MCL (no tiene cliente propio: cada linea indica el cliente de su carga), por eso no usa el
 * aislamiento por cliente y los usuarios externos no tienen permiso para verlo.
 */
class Retiro extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'aereo_retiros';
    protected string $entidadEstados = 'retiro';

    protected $fillable = ['numero', 'empresa_transporte', 'empresa_transporte_id', 'agente_mcl', 'ubicacion_retiro', 'ubicacion_entrega', 'retiro_programado_en', 'notas', 'estado_id'];

    /** Conversiones: la fecha programada es fecha-hora (UTC). */
    protected function casts(): array
    {
        return ['retiro_programado_en' => 'datetime'];
    }

    /** Al crear sin numero, toma el proximo de la numeracion atomica `retiro` (PU-0000001...). */
    protected static function booted(): void
    {
        static::creating(function (Retiro $retiro) {
            $retiro->numero ??= Numeracion::tomar('retiro');
        });
    }

    /** Todas las lineas (vigentes y anuladas). */
    public function lineas(): HasMany
    {
        return $this->hasMany(RetiroLinea::class, 'retiro_id');
    }

    /** Solo las lineas vigentes (las anuladas se conservan para la historia). */
    public function lineasVigentes(): HasMany
    {
        return $this->lineas()->conEstado('vigente');
    }

    /** True mientras la orden admite cambios en sus datos y lineas. */
    public function esEditable(): bool
    {
        return $this->estaEn('borrador');
    }

    /** Completa la orden: exige al menos una linea vigente y de donde se retira y adonde se entrega. */
    public function completar(): void
    {
        if (! $this->esEditable()) {
            throw new OperacionNoPermitida('Solo se completa una orden en borrador.');
        }
        if (! $this->lineasVigentes()->exists()) {
            throw new OperacionNoPermitida('La orden no tiene lineas vigentes: agregue al menos una.');
        }
        if (blank($this->ubicacion_retiro) || blank($this->ubicacion_entrega)) {
            throw new OperacionNoPermitida('Indique de donde se retira y adonde se entrega antes de completar.');
        }
        $this->cambiarEstado('completo', 'Orden completada');
    }

    /** Cancela la orden (con motivo) y anula en cascada sus lineas vigentes: nada queda "huerfano". */
    public function cancelar(string $motivo): void
    {
        foreach ($this->lineasVigentes()->get() as $linea) {
            $linea->cambiarEstado('anulada', "Orden {$this->numero} cancelada: {$motivo}");
        }
        $this->cambiarEstado('cancelado', $motivo);
    }

    /** AISLAMIENTO POR CLIENTE (defensa en profundidad: hoy solo el personal interno tiene permiso de ver retiros): una orden se ve si alguna de sus lineas es del cliente. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->whereHas('lineas', fn ($l) => $l->withoutGlobalScopes()->where('cliente_id', $clienteId));
    }
}
