<?php

namespace Database\Seeders;

use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/**
 * Estados iniciales del sistema. Es idempotente: se puede ejecutar varias veces sin duplicar
 * (y nunca borra nada). Cada modulo nuevo agrega aqui o en su propio seeder los estados de sus entidades.
 */
class EstadosSeeder extends Seeder
{
    /** Crea los estados iniciales (usuario, rol, permiso, modulo y asignacion) sin duplicar ni borrar nada. */
    public function run(): void
    {
        $estados = [
            // entidad => [codigo => [nombre, es_final]]
            'usuario' => ['activo' => ['Activo', false], 'inactivo' => ['Inactivo', false], 'bloqueado' => ['Bloqueado', false]],
            'rol' => ['activo' => ['Activo', false], 'inactivo' => ['Inactivo', false]],
            'permiso' => ['activo' => ['Activo', false], 'inactivo' => ['Inactivo', false]],
            'modulo' => ['activo' => ['Activo', false], 'planificado' => ['Planificado', false], 'inactivo' => ['Inactivo', false]],
            // Estado de las filas de relacion (usuario<->rol, rol<->permiso): "quitar" = pasar a inactivo.
            'asignacion' => ['activo' => ['Vigente', false], 'inactivo' => ['Quitada', false]],
        ];

        foreach ($estados as $entidad => $lista) {
            foreach ($lista as $codigo => [$nombre, $final]) {
                Estado::firstOrCreate(
                    ['entidad' => $entidad, 'codigo' => $codigo],
                    ['nombre' => $nombre, 'es_final' => $final, 'es_sistema' => true],
                );
            }
        }
    }
}
