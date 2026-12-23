<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Recepcion fisica de una guia en bodega.
 * Estados: pendiente_fisica -> en_fisica -> completa | forzada (cierre con motivo); cancelada.
 *
 * CORRIGE: en la referencia el "cierre forzado" existia sin motivo ni tablero (6 recepciones con piezas
 * pendientes). Aqui forzar exige motivo y queda en el historial.
 */
class Recepcion extends Model
{
    use Auditable, SinBorrado, \App\Nucleo\Concerns\LimitadoPorCliente;

    protected $table = 'aereo_recepciones';
    protected string $entidadEstados = 'recepcion';

    protected $fillable = ['guia_id', 'tipo_carga_id', 'observaciones', 'empresa_transporte_id', 'estado_id', 'numero_warehouse', 'split_repartido_en', 'creada_desde_split_de_id'];

    public function guia(): BelongsTo
    {
        return $this->belongsTo(Guia::class, 'guia_id');
    }

    /** Empresa de transporte que trajo la carga (null si no se informo). */
    public function empresaTransporte(): BelongsTo
    {
        return $this->belongsTo(\App\Modulos\Maestros\Modelos\EmpresaTransporte::class, 'empresa_transporte_id');
    }

    public function tipoCarga(): BelongsTo
    {
        return $this->belongsTo(TipoCarga::class, 'tipo_carga_id');
    }

    public function bultos(): HasMany
    {
        return $this->hasMany(Bulto::class, 'recepcion_id');
    }

    /** true si todavia admite registrar bultos. */
    public function admiteBultos(): bool
    {
        return $this->estaEn('pendiente_fisica') || $this->estaEn('en_fisica');
    }

    /** Se llama al registrar el primer bulto: la recepcion pasa a 'en_fisica'. */
    public function alRegistrarBulto(): void
    {
        if ($this->estaEn('pendiente_fisica')) {
            $this->cambiarEstado('en_fisica', 'Primer bulto registrado');
        }
        $this->guia->sincronizarRecepcion();
    }

    /**
     * Completa la recepcion: solo si la guia ya tiene recibidas todas sus piezas declaradas.
     *
     * @throws OperacionNoPermitida si faltan piezas
     */
    public function completar(): void
    {
        $guia = $this->guia;
        $faltan = $guia->piezas_declaradas - $guia->piezasRecibidas();

        if ($faltan > 0) {
            throw new OperacionNoPermitida("No se puede completar la recepcion: faltan {$faltan} pieza(s). Use el cierre forzado con motivo.");
        }

        $this->cambiarEstado('completa', 'Recepcion completa');
        $guia->sincronizarRecepcion();
    }

    /** Cierra la recepcion con piezas faltantes (exige motivo; queda auditado). */
    public function forzarCierre(string $motivo): void
    {
        $this->cambiarEstado('forzada', $motivo);
    }

    /** AISLAMIENTO POR CLIENTE (ver LimitadoPorCliente): como se llega desde este modelo hasta el cliente. */
    public function restringirACliente(\Illuminate\Database\Eloquent\Builder $consulta, int $clienteId): void
    {
        $consulta->whereHas('guia', fn ($g) => $g->withoutGlobalScopes()->whereHas('booking', fn ($b) => $b->withoutGlobalScopes()->where('cliente_id', $clienteId)));
    }
}
