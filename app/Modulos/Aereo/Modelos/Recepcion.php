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
    use Auditable, SinBorrado;

    protected $table = 'aereo_recepciones';
    protected string $entidadEstados = 'recepcion';

    protected $fillable = ['guia_id', 'tipo_carga_id', 'observaciones', 'estado_id'];

    public function guia(): BelongsTo
    {
        return $this->belongsTo(Guia::class, 'guia_id');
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
}
