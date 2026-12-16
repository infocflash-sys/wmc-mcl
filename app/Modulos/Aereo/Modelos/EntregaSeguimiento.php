<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * SEGUIMIENTO del camion de una orden de entrega, por hitos en orden fijo. Estados: pendiente (sin hitos) -> en_curso -> completado
 * (al marcar el fin de descarga). Cada hito se marca una sola vez y solo si el anterior ya esta marcado.
 */
class EntregaSeguimiento extends Model
{
    use Auditable, SinBorrado;

    /** Hitos en orden: columna => etiqueta. */
    public const HITOS = [
        'llegada_mcl_en' => 'Llegada a MCL', 'camion_cargado_en' => 'Camión cargado', 'llegada_aerolinea_en' => 'Llegada a la aerolínea',
        'puerta_asignada_en' => 'Puerta asignada', 'descarga_inicio_en' => 'Inicio de descarga', 'descarga_fin_en' => 'Fin de descarga',
    ];

    protected $table = 'aereo_entregas_seguimiento';
    protected string $entidadEstados = 'entrega_seguimiento';

    protected $fillable = ['orden_entrega_id', 'aerolinea', 'llegada_mcl_en', 'camion_cargado_en', 'llegada_aerolinea_en', 'puerta_asignada_en', 'descarga_inicio_en', 'descarga_fin_en', 'estado_id'];

    /** Conversion: cada hito es fecha-hora. */
    protected function casts(): array
    {
        return array_fill_keys(array_keys(self::HITOS), 'datetime');
    }

    /** Orden a la que pertenece. */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenEntrega::class, 'orden_entrega_id');
    }

    /** Marca el hito indicado ahora: debe existir, no estar marcado y tener marcado el anterior. */
    public function marcar(string $hito): void
    {
        $columnas = array_keys(self::HITOS);
        $pos = array_search($hito, $columnas, true);
        if ($pos === false) {
            throw new OperacionNoPermitida('Hito desconocido.');
        }
        if ($this->{$hito}) {
            throw new OperacionNoPermitida('Ese hito ya fue marcado.');
        }
        if ($pos > 0 && ! $this->{$columnas[$pos - 1]}) {
            throw new OperacionNoPermitida('Falta marcar antes: ' . self::HITOS[$columnas[$pos - 1]] . '.');
        }
        $this->{$hito} = now();
        $destino = $pos === count($columnas) - 1 ? "completado" : "en_curso";
        if ($this->estaEn($destino)) {
            $this->save();                                              // mismo estado: solo se guarda la hora del hito
        } else {
            $this->cambiarEstado($destino, "Hito: " . self::HITOS[$hito]);
        }
    }
}
