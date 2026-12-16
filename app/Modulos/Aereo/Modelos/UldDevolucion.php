<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** DEVOLUCION de ULD vacias a la aerolinea, con su comprobante. Estados: vigente -> anulada (con motivo). */
class UldDevolucion extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_uld_devoluciones';
    protected string $entidadEstados = 'uld_devolucion';

    protected $fillable = ['devuelta_en', 'recibido_por', 'destino', 'clientes', 'total_declarado', 'comprobante_nombre', 'notas', 'fuente', 'estado_id'];

    /** Conversion: fecha-hora de la devolucion. */
    protected function casts(): array
    {
        return ['devuelta_en' => 'datetime'];
    }

    /** ULD devueltas. */
    public function ulds(): HasMany
    {
        return $this->hasMany(UldDevolucionUld::class, 'devolucion_id');
    }

    /** Agrega las ULD de una lista de numeros (sin repetir), enlazando las que existen como ULD armadas. */
    public function agregarUlds(array $numeros): int
    {
        $n = 0;
        foreach (array_unique(array_filter(array_map(fn ($x) => strtoupper(trim(rtrim((string) $x, '.'))), $numeros))) as $numero) {
            if ($this->ulds()->where('uld_numero', $numero)->exists()) {
                continue;
            }
            UldDevolucionUld::create(['devolucion_id' => $this->id, 'uld_numero' => substr($numero, 0, 30), 'uld_id' => Uld::where('numero', $numero)->value('id'), 'estado_id' => Estado::idDe('uld_devolucion_uld', 'vigente')]);
            $n++;
        }

        return $n;
    }
}
