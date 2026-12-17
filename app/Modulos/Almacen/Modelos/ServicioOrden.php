<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * ORDEN DE SERVICIO DE BODEGA (SO). Estados: solicitada -> ingresada (check in) -> recibida -> en_proceso -> completada -> facturada;
 * anulada (final, con motivo, solo antes de facturar). "facturada" la marca la facturacion; las fechas de cada hito se completan solas.
 * El numero es SO-AAMMDD-NNNN (contador por dia, como en la referencia).
 */
class ServicioOrden extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    public const TIPOS_CARGA = ['GENERAL' => 'General', 'DG' => 'Mercancía peligrosa', 'SPECIAL' => 'Especial', 'OTHER' => 'Otra'];

    protected $table = 'alm_servicio_ordenes';
    protected string $entidadEstados = 'alm_servicio_orden';
    protected $fillable = [
        'numero', 'cliente_id', 'awb_numero', 'referencia', 'piezas_declaradas', 'peso_declarado_kg', 'descripcion_carga', 'tipo_carga', 'modo_carga', 'notas', 'recibo_id',
        'solo_transporte', 'solo_tarifa', 'transporte_tipo', 'bup_cantidad', 'retiro_desde', 'entregar_en', 'ulds', 'ingresada_en', 'recibida_en', 'completada_en', 'facturada_en',
        'cerrada_en', 'prueba_entrega_en', 'prueba_entrega_notas', 'motivo_anulacion', 'estado_id',
    ];

    /** Conversiones: fechas y banderas. */
    protected function casts(): array
    {
        return ['ingresada_en' => 'datetime', 'recibida_en' => 'datetime', 'completada_en' => 'datetime', 'facturada_en' => 'datetime', 'cerrada_en' => 'datetime',
            'prueba_entrega_en' => 'datetime', 'solo_transporte' => 'boolean', 'solo_tarifa' => 'boolean'];
    }

    /** Cliente que pidio el servicio. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(\App\Modulos\Maestros\Modelos\Cliente::class, 'cliente_id');
    }

    /** Recibo (WR) donde quedo la carga, si se quedo en bodega. */
    public function recibo(): BelongsTo
    {
        return $this->belongsTo(Recibo::class, 'recibo_id')->withoutGlobalScopes();
    }

    /** Servicios pedidos. */
    public function items(): HasMany
    {
        return $this->hasMany(ServicioItem::class, 'orden_id')->orderBy('id');
    }

    /** Guias de la orden. */
    public function awbs(): HasMany
    {
        return $this->hasMany(ServicioAwb::class, 'orden_id')->orderBy('id');
    }

    /** Inspecciones realizadas. */
    public function inspecciones(): HasMany
    {
        return $this->hasMany(ServicioInspeccion::class, 'orden_id')->orderBy('id');
    }

    /** Ordenes de entrega al transportista. */
    public function entregas(): HasMany
    {
        return $this->hasMany(ServicioEntrega::class, 'orden_id')->orderBy('id');
    }

    /** Documentos adjuntos. */
    public function documentos(): HasMany
    {
        return $this->hasMany(ServicioDocumento::class, 'orden_id')->orderBy('id');
    }

    /** Proximo numero SO-AAMMDD-NNNN: el contador reinicia cada dia; se bloquea la tabla del dia para que dos altas no repitan numero. */
    public static function proximoNumero(): string
    {
        return DB::transaction(function () {
            $prefijo = 'SO-' . now()->format('ymd') . '-';
            $ultimo = static::withoutGlobalScopes()->where('numero', 'like', $prefijo . '%')->lockForUpdate()->orderByDesc('numero')->value('numero');

            return $prefijo . str_pad((string) (($ultimo ? (int) substr($ultimo, -4) : 0) + 1), 4, '0', STR_PAD_LEFT);
        });
    }

    /** Crea la orden en estado solicitada con su numero. */
    public static function solicitar(array $datos): self
    {
        $orden = new self($datos + ['numero' => self::proximoNumero()]);
        $orden->estado_id = Estado::idDe('alm_servicio_orden', 'solicitada');
        $orden->save();

        return $orden;
    }

    /** Pasa al estado siguiente (completa la fecha del hito). */
    public function avanzar(string $codigo): void
    {
        $this->cambiarEstado($codigo);
        $campo = ['ingresada' => 'ingresada_en', 'recibida' => 'recibida_en', 'completada' => 'completada_en'][$codigo] ?? null;
        if ($campo && ! $this->{$campo}) {
            $this->forceFill([$campo => now()])->save();
        }
    }

    /** Anula la orden con motivo; una orden ya facturada no se anula. */
    public function anular(string $motivo): void
    {
        if ($this->estaEn('facturada')) {
            throw new OperacionNoPermitida('La orden ya está facturada: no se anula.');
        }
        $this->cambiarEstado('anulada', $motivo);
        $this->forceFill(['motivo_anulacion' => mb_substr($motivo, 0, 255)])->save();
    }

    /** Agrega un servicio pendiente a la orden (no a una anulada o facturada). */
    public function agregarItem(array $d): ServicioItem
    {
        if ($this->estaEn('anulada') || $this->estaEn('facturada')) {
            throw new OperacionNoPermitida('La orden ya no admite servicios (anulada o facturada).');
        }

        return ServicioItem::create($d + ['orden_id' => $this->id, 'estado_id' => Estado::idDe('alm_servicio_item', 'pendiente')]);
    }

    /** AISLAMIENTO POR CLIENTE: la orden lleva su cliente directo. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->where($this->getTable() . '.cliente_id', $clienteId);
    }
}
