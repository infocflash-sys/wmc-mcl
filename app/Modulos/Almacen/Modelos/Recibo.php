<?php

namespace App\Modulos\Almacen\Modelos;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * RECIBO DE ALMACEN (WR): carga de un cliente en la bodega. Estados: recibido -> reservado (booking de contenedor) -> despachado;
 * cancelado y fusionado son finales (con motivo). El cliente externo solo ve los suyos (LimitadoPorCliente).
 */
class Recibo extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    public const TIPOS_CARGA = ['LOC' => 'Local', 'BOND' => 'Bajo aduana'];

    protected $table = 'alm_recibos';
    protected string $entidadEstados = 'alm_recibo';

    protected $fillable = [
        'numero', 'cliente_id', 'consignatario', 'empresa', 'po_numero', 'tipo_carga', 'puerto_origen', 'puerto_destino', 'awb_numero', 'orden_servicio_numero', 'piezas_declaradas',
        'total_cantidad', 'total_cbm', 'total_peso_kg', 'observaciones', 'contenedor_numero', 'recibido_en', 'despachado_en', 'motivo_cancelacion', 'fusionado_en_id', 'estado_id',
    ];

    /** Conversiones: fechas y totales. */
    protected function casts(): array
    {
        return ['recibido_en' => 'datetime', 'despachado_en' => 'datetime', 'total_cbm' => 'decimal:4', 'total_peso_kg' => 'decimal:3'];
    }

    /** Cliente dueno de la carga. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withoutGlobalScopes();
    }

    /** Lineas de embalaje activas. */
    public function lineas(): HasMany
    {
        return $this->hasMany(ReciboLinea::class, 'recibo_id')->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'))->orderBy('orden');
    }

    /** Lineas por SKU activas. */
    public function skuLineas(): HasMany
    {
        return $this->hasMany(ReciboSkuLinea::class, 'recibo_id')->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'));
    }

    /** Agrega una linea de embalaje, calcula su cbm si hay medidas y actualiza los totales del recibo. Solo con el recibo recibido o reservado. */
    public function agregarLinea(array $d): ReciboLinea
    {
        if (! ($this->estaEn('recibido') || $this->estaEn('reservado'))) {
            throw new \App\Nucleo\Excepciones\OperacionNoPermitida('El recibo ya no admite líneas (despachado, cancelado o fusionado).');
        }
        $cantidad = (int) ($d['cantidad'] ?? 1);
        if (empty($d['cbm']) && ! empty($d['largo_cm']) && ! empty($d['ancho_cm']) && ! empty($d['alto_cm'])) {
            $d['cbm'] = round($d['largo_cm'] * $d['ancho_cm'] * $d['alto_cm'] / 1000000 * $cantidad, 4);
        }
        $linea = ReciboLinea::create($d + ['recibo_id' => $this->id, 'cantidad' => $cantidad, 'orden' => ($this->lineas()->max('orden') ?? 0) + 1, 'estado_id' => Estado::idDe('alm_recibo_linea', 'activa')]);
        $this->recalcularTotales();

        return $linea;
    }

    /** Totales del recibo = suma de sus lineas activas. */
    public function recalcularTotales(): void
    {
        $l = $this->lineas()->reorder()->selectRaw('coalesce(sum(cantidad),0) c, coalesce(sum(cbm),0) v, coalesce(sum(peso_kg),0) p')->first();
        $this->forceFill(['total_cantidad' => $l->c, 'total_cbm' => $l->v, 'total_peso_kg' => $l->p])->save();
    }

    /** AISLAMIENTO POR CLIENTE: el recibo lleva su cliente directo. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->where($this->getTable() . '.cliente_id', $clienteId);
    }

    /** Cargos de almacen generados por este elemento (con cualquier estado). */
    public function cargos(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AlmCargo::class, str_contains(static::class, 'Recibo') ? 'recibo_id' : 'despacho_id')->withoutGlobalScopes();
    }
}
