<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Avance del screening de UN AWB dentro de un booking. Estados pendiente -> parcial -> completo. */
class ScreeningAwb extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_screening_awbs';
    protected string $entidadEstados = 'screening_awb';

    protected $fillable = ['screening_id', 'guia_id', 'awb', 'piezas_declaradas', 'piezas_verificadas', 'excede', 'estado_id'];

    /** Screening (del booking) al que pertenece. */
    public function screening(): BelongsTo
    {
        return $this->belongsTo(Screening::class, 'screening_id');
    }

    /** Certificados de este AWB (los reemplazados siguen ahi pero no suman). */
    public function certificados(): HasMany
    {
        return $this->hasMany(ScreeningCertificado::class, 'screening_awb_id');
    }

    /** AWB con el guion de siempre (3 + 8 digitos) para mostrar. */
    public function awbVisible(): string
    {
        return substr($this->awb, 0, 3) . '-' . substr($this->awb, 3);
    }
}
