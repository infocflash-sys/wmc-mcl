<?php

namespace App\Modulos\Maestros\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Eloquent\Model;

/** EMPRESA DE TRANSPORTE: quien trae o retira la carga. Una sola fila por empresa aunque se escriba distinto. Estados: activo, inactivo. */
class EmpresaTransporte extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'empresas_transporte';
    protected string $entidadEstados = 'empresa_transporte';

    protected $fillable = ['nombre', 'nombre_normalizado', 'estado_id'];

    /** Forma comparable de un nombre: mayusculas, solo letras y numeros ("GEO & P" y "GEO&P" dan "GEOP"). */
    public static function normalizar(string $nombre): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper(\Illuminate\Support\Str::ascii($nombre)));
    }

    /** Devuelve la empresa con ese nombre (sin distinguir como se escriba) o la crea activa. Nombre vacio => null. */
    public static function buscarOCrear(?string $nombre): ?self
    {
        $nombre = trim((string) $nombre);
        $clave = self::normalizar($nombre);
        if ($clave === '') {
            return null;
        }

        return self::firstOrCreate(['nombre_normalizado' => $clave], ['nombre' => mb_substr($nombre, 0, 120), 'estado_id' => Estado::idDe('empresa_transporte', 'activo')]);
    }
}
