<?php

namespace Database\Seeders;

use App\Modulos\Administracion\Modelos\Rol;
use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Correcciones\PuntoNoRetorno;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/**
 * MODULO MANTENIMIENTO (pedido del usuario 2026-12-16): un rol preferencial con herramientas por pantalla para corregir
 * guias, bookings, valores, pesos y estados sin tocar la base. Regla: se edita SOLO hasta el punto de no retorno de cada
 * estado. Este seeder (idempotente) crea el rol, sus permisos y las reglas por campo de la guia:
 *  - pesos y piezas: bloqueados con la guia armada, con el vuelo en proceso (ya operando) o con manifiesto vigente;
 *  - mercancia peligrosa / baterias: bloqueadas con la guia armada.
 * Son SUPUESTOS editables desde Administracion > Puntos de no retorno (activar/desactivar o agregar mas).
 */
class MantenimientoSeeder extends Seeder
{
    /** Crea rol, permisos y reglas de no retorno por campo. */
    public function run(): void
    {
        Rol::firstOrCreate(['codigo' => 'mantenimiento'], ['nombre' => 'Mantenimiento', 'descripcion' => 'Corrige datos, estados y documentos de la plataforma hasta el punto de no retorno', 'estado_id' => Estado::idDe('rol', 'activo')]);
        RegistradorPermisos::registrar('mantenimiento', 'Mantenimiento', 'activo', ['mantenimiento.ver' => 'Entrar al módulo de Mantenimiento (buscar registros, ver qué se puede corregir y el libro de correcciones)']);
        RegistradorPermisos::conceder('mantenimiento', [
            'mantenimiento.ver', 'aereo.guias.ver', 'aereo.guias.corregir', 'aereo.guias.forzar_estado', 'aereo.bookings.ver', 'aereo.bookings.corregir', 'aereo.bookings.forzar_estado',
            'administracion.puntos_no_retorno.ver', 'administracion.auditoria.ver',
        ]);

        $pesos = ['peso_bruto_kg' => 'el peso bruto', 'peso_cobrable_kg' => 'el peso cobrable', 'piezas_declaradas' => 'las piezas declaradas'];
        foreach ($pesos as $campo => $texto) {
            $this->regla('guia', 'guia', 'armada', $campo, "La guía ya está armada: no se cambia {$texto}.");
            $this->regla('guia', 'vuelo', 'en_proceso', $campo, "El vuelo ya está en operación: no se cambia {$texto} de sus guías.");
            $this->regla('guia', 'manifiesto', 'vigente', $campo, "La guía ya tiene un manifiesto cargado: no se cambia {$texto}.");
        }
        foreach (['tiene_mercancia_peligrosa' => 'la marca de mercancía peligrosa', 'tiene_baterias_litio' => 'la marca de baterías de litio'] as $campo => $texto) {
            $this->regla('guia', 'guia', 'armada', $campo, "La guía ya está armada: no se cambia {$texto}.");
        }
    }

    /** Crea (si falta) una regla: sobre `$objetivo`, mirando el estado de `$estadoDe`, bloquea el `$campo` cuando esta en `$codigo`. */
    private function regla(string $objetivo, string $estadoDe, string $codigo, string $campo, string $mensaje): void
    {
        PuntoNoRetorno::firstOrCreate(
            ['entidad_objetivo' => $objetivo, 'entidad_estado' => $estadoDe, 'estado_bloqueante_id' => Estado::idDe($estadoDe, $codigo), 'campo' => $campo],
            ['descripcion' => $mensaje, 'estado_id' => Estado::idDe('punto_no_retorno', 'activo')],
        );
    }
}
