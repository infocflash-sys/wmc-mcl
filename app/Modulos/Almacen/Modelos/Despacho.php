<?php

namespace App\Modulos\Almacen\Modelos;

use App\Modulos\Maestros\Modelos\EmpresaTransporte;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * DESPACHO EN CONTENEDOR. Estados: reservado -> salido | cancelado. Al reservar, sus recibos pasan a "reservado"; al salir
 * (gate out, con contenedor y sello) pasan a "despachado" con el numero de contenedor; al cancelar vuelven a "recibido".
 */
class Despacho extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_despachos';
    protected string $entidadEstados = 'alm_despacho';

    protected $fillable = [
        'booking_numero', 'contenedor_tamano', 'naviera', 'empresa_transporte_id', 'programado_en', 'tipo_carga_manipulacion', 'drayage', 'mercancia_peligrosa', 'carga_parcial',
        'total_cantidad', 'total_cbm', 'total_peso_kg', 'contenedor_numero', 'sello_numero', 'bol_numero', 'salida_en', 'facturacion', 'motivo_cancelacion', 'estado_id',
    ];

    /** Conversiones: fechas y banderas. */
    protected function casts(): array
    {
        return ['programado_en' => 'datetime', 'salida_en' => 'datetime', 'drayage' => 'boolean', 'mercancia_peligrosa' => 'boolean', 'carga_parcial' => 'boolean'];
    }

    /** Empresa de transporte. */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(EmpresaTransporte::class, 'empresa_transporte_id');
    }

    /** Recibos incluidos (solo los activos). */
    public function recibos(): HasMany
    {
        return $this->hasMany(DespachoRecibo::class, 'despacho_id')->whereHas('estado', fn ($e) => $e->where('codigo', 'activo'));
    }

    /** Crea una reserva con los recibos indicados (deben estar en estado recibido): los reserva y suma sus totales. */
    public static function reservar(array $datos, array $reciboIds): self
    {
        return DB::transaction(function () use ($datos, $reciboIds) {
            $recibos = Recibo::withoutGlobalScopes()->whereIn('id', $reciboIds)->lockForUpdate()->get();
            if ($recibos->isEmpty() || $recibos->count() !== count(array_unique($reciboIds))) {
                throw new OperacionNoPermitida('Elija al menos un recibo existente.');
            }
            foreach ($recibos as $r) {
                if (! $r->estaEn('recibido')) {
                    throw new OperacionNoPermitida("El recibo {$r->numero} no está disponible (estado {$r->estado->nombre}).");
                }
            }
            $d = self::create($datos + ['total_cantidad' => $recibos->sum('total_cantidad'), 'total_cbm' => $recibos->sum('total_cbm'), 'total_peso_kg' => $recibos->sum('total_peso_kg'), 'estado_id' => Estado::idDe('alm_despacho', 'reservado')]);
            foreach ($recibos as $r) {
                DespachoRecibo::create(['despacho_id' => $d->id, 'recibo_id' => $r->id, 'estado_id' => Estado::idDe('alm_despacho_recibo', 'activo')]);
                $r->cambiarEstado('reservado', "Reservado en {$d->booking_numero}");
            }

            return $d;
        });
    }

    /** Registra la salida (gate out): exige contenedor y sello; los recibos pasan a despachados con el contenedor. */
    public function salir(string $contenedor, string $sello): void
    {
        if (! $this->estaEn('reservado')) {
            throw new OperacionNoPermitida('Solo un despacho reservado puede salir.');
        }
        DB::transaction(function () use ($contenedor, $sello) {
            $this->forceFill(['contenedor_numero' => $contenedor, 'sello_numero' => $sello, 'salida_en' => now()])->save();
            $this->cambiarEstado('salido', 'Gate out');
            foreach ($this->recibos()->with('recibo')->get() as $dr) {
                $dr->recibo->forceFill(['contenedor_numero' => $contenedor, 'despachado_en' => now()])->save();
                $dr->recibo->cambiarEstado('despachado', "Salió en {$contenedor}");
            }
        });
    }

    /** Cancela la reserva (motivo obligatorio) y libera los recibos. */
    public function cancelar(string $motivo): void
    {
        if (! $this->estaEn('reservado')) {
            throw new OperacionNoPermitida('Solo se cancela un despacho reservado.');
        }
        DB::transaction(function () use ($motivo) {
            $this->motivo_cancelacion = $motivo;
            $this->cambiarEstado('cancelado', $motivo);
            foreach ($this->recibos()->with('recibo')->get() as $dr) {
                $dr->recibo->cambiarEstado('recibido', "Se canceló la reserva {$this->booking_numero}");
            }
        });
    }

    /** Cargos de almacen generados por este elemento (con cualquier estado). */
    public function cargos(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AlmCargo::class, str_contains(static::class, 'Recibo') ? 'recibo_id' : 'despacho_id')->withoutGlobalScopes();
    }
}
