<?php

namespace App\Modulos\Administracion\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Contador de documentos (liquidacion, factura, nota de credito, recibo).
 * `tomar()` entrega el numero siguiente de forma atomica: se bloquea la fila durante la transaccion, asi dos usuarios
 * simultaneos nunca reciben el mismo numero. Un numero tomado NO se devuelve (los huecos se explican, no se reusan).
 */
class Numeracion extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'numeraciones';
    protected string $entidadEstados = 'numeracion';
    protected $fillable = ['codigo', 'nombre', 'descripcion', 'prefijo', 'longitud', 'siguiente_numero', 'estado_id'];

    /** El avance del contador es ruido de auditoria; los cambios MANUALES del administrador se auditan en el controlador. */
    protected array $auditoriaIgnorar = ['siguiente_numero'];

    /** Otorga el proximo numero formateado (prefijo + ceros + numero), ej. 'FA-0001-00000042'. */
    public static function tomar(string $codigo): string
    {
        return DB::transaction(function () use ($codigo) {
            $n = static::where('codigo', $codigo)->lockForUpdate()->first();
            if (! $n || ! $n->estaEn('activo')) {
                throw new OperacionNoPermitida("La numeración «{$codigo}» no existe o está inactiva.");
            }
            $numero = $n->siguiente_numero;
            $n->siguiente_numero = $numero + 1;
            $n->save();   // el avance normal no genera auditoria de la numeracion: el documento emitido ya queda auditado

            return $n->prefijo . str_pad((string) $numero, $n->longitud, '0', STR_PAD_LEFT);
        });
    }
}
