<?php

namespace Database\Seeders;

use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Maquina de estados de las entidades de Fase 0 (usuario, rol, permiso, modulo, asignacion).
 * Cada modulo nuevo declara aqui o en su propio seeder las transiciones de sus entidades.
 * Idempotente: repetirlo no duplica ni borra nada.
 */
class TransicionesSeeder extends Seeder
{
    public function run(): void
    {
        // Usuario: activo <-> inactivo, activo <-> bloqueado, y un bloqueado puede pasar a inactivo.
        $this->permitir('usuario', [
            ['activo', 'inactivo'], ['inactivo', 'activo'],
            ['activo', 'bloqueado'], ['bloqueado', 'activo'],
            ['bloqueado', 'inactivo'], ['inactivo', 'bloqueado'],
        ]);

        // Rol, permiso y asignaciones (usuario<->rol, rol<->permiso): se activan y se desactivan.
        foreach (['rol', 'permiso', 'asignacion'] as $entidad) {
            $this->permitir($entidad, [['activo', 'inactivo'], ['inactivo', 'activo']], motivo: false);
        }

        // Modulo: nace 'planificado', se activa cuando se construye y luego puede pausarse/reactivarse.
        // No se puede volver a 'planificado' ni saltar de 'planificado' a 'inactivo'.
        $this->permitir('modulo', [['planificado', 'activo'], ['activo', 'inactivo'], ['inactivo', 'activo']]);
    }

    /** Declara pares permitidos origen -> destino para una entidad. */
    private function permitir(string $entidad, array $pares, bool $motivo = true): void
    {
        foreach ($pares as [$desde, $hacia]) {
            $origen = Estado::idDe($entidad, $desde);
            $destino = Estado::idDe($entidad, $hacia);

            // insertOrIgnore: agrega lo que falta pero no pisa lo que un administrador cambio en pantalla.
            DB::table('estado_transiciones')->insertOrIgnore([
                'estado_origen_id' => $origen, 'estado_destino_id' => $destino,
                'entidad' => $entidad, 'requiere_motivo' => $motivo, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
