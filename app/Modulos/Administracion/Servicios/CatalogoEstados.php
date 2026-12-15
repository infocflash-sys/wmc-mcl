<?php

namespace App\Modulos\Administracion\Servicios;

use App\Nucleo\Estados\Estado;
use Illuminate\Support\Facades\DB;

/**
 * Consultas compartidas por las pantallas de estados y de transiciones (EstadoController y TransicionController).
 * Solo lectura: nunca modifica el catalogo.
 */
class CatalogoEstados
{
    /** Estados de un tipo de elemento ordenados por nombre; si el tipo no existe responde 404. */
    public static function deEntidad(string $entidad)
    {
        $estados = Estado::where('entidad', $entidad)->orderBy('nombre')->get();

        return $estados->isEmpty() ? abort(404) : $estados;
    }

    /** Un estado concreto, buscado DENTRO de su tipo de elemento (un id de otro tipo da 404). */
    public static function estado(string $entidad, int $id): Estado
    {
        return Estado::where('entidad', $entidad)->where('id', $id)->first() ?? abort(404);
    }

    /**
     * Cantidad de elementos que hay hoy en cada estado, sumando todas las tablas que tienen `estado_id`
     * (una consulta agrupada por tabla). Sirve para no desactivar un estado ocupado ni dejar elementos sin salida.
     *
     * @return array<int,int> id de estado => cantidad de elementos
     */
    public static function usosPorEstado(): array
    {
        $tablas = DB::table('information_schema.COLUMNS')->whereRaw('TABLE_SCHEMA = DATABASE()')->where('COLUMN_NAME', 'estado_id')->pluck('TABLE_NAME');
        $usos = [];
        foreach ($tablas as $tabla) {
            foreach (DB::table($tabla)->select('estado_id', DB::raw('count(*) as n'))->groupBy('estado_id')->pluck('n', 'estado_id') as $id => $n) {
                $usos[$id] = ($usos[$id] ?? 0) + $n;
            }
        }

        return $usos;
    }
}
