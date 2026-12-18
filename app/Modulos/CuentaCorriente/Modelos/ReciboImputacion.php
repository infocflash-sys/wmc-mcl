<?php

namespace App\Modulos\CuentaCorriente\Modelos;

use App\Modulos\Aereo\Modelos\CobroAereo;
use App\Modulos\Aereo\Modelos\LiquidacionAerea;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** IMPUTACION de un recibo a una factura (liquidacion aerea): cuanto de ese pago cancela esa factura, con el cobro que la registra. */
class ReciboImputacion extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'cc_recibo_imputaciones';
    protected string $entidadEstados = 'cc_recibo_imputacion';
    protected $fillable = ['recibo_id', 'liquidacion_id', 'cobro_id', 'monto', 'estado_id'];

    /** Factura cancelada. */
    public function liquidacion(): BelongsTo
    {
        return $this->belongsTo(LiquidacionAerea::class, 'liquidacion_id')->withoutGlobalScopes();
    }

    /** Cobro de la liquidacion que genero esta imputacion. */
    public function cobro(): BelongsTo
    {
        return $this->belongsTo(CobroAereo::class, 'cobro_id')->withoutGlobalScopes();
    }
}
