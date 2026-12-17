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
            'aereo.vuelos.ver', 'aereo.vuelos.corregir', 'aereo.vuelos.forzar_estado', 'aereo.recepciones.ver', 'aereo.recepciones.corregir', 'aereo.recepciones.forzar_estado',
            'aereo.retiros.ver', 'aereo.retiros.corregir', 'aereo.retiros.forzar_estado', 'aereo.pedidos_retiro.ver', 'aereo.pedidos_retiro.corregir', 'aereo.pedidos_retiro.forzar_estado',
            'aereo.holds.ver', 'aereo.holds.corregir', 'aereo.holds.forzar_estado',
            'aereo.screenings.ver', 'aereo.screenings.corregir', 'aereo.screenings.forzar_estado', 'aereo.manifiestos.ver', 'aereo.manifiestos.corregir', 'aereo.manifiestos.forzar_estado',
            'administracion.puntos_no_retorno.ver', 'administracion.auditoria.ver',
        ]);

        // Puntos de no retorno de las demas entidades (SUPUESTOS editables en Administracion): no se corrige lo ya cerrado.
        foreach ([['vuelo', 'vuelo', 'cerrado', 'El vuelo está cerrado: reábralo antes de corregirlo.'], ['vuelo', 'vuelo', 'cancelado', 'El vuelo está cancelado: no admite correcciones.'],
            ['recepcion', 'recepcion', 'completa', 'La recepción está completa: no admite correcciones.'], ['recepcion', 'recepcion', 'forzada', 'La recepción fue cerrada a la fuerza: no admite correcciones.'], ['recepcion', 'recepcion', 'cancelada', 'La recepción está cancelada: no admite correcciones.'],
            ['retiro', 'retiro', 'cancelado', 'El retiro está cancelado: no admite correcciones.'],
            ['pedido_retiro', 'pedido_retiro', 'procesado', 'El pedido ya generó su retiro: corrija el retiro.'], ['pedido_retiro', 'pedido_retiro', 'cancelado', 'El pedido está cancelado: no admite correcciones.'],
            ['hold', 'hold', 'completado', 'El hold está completado: reábralo antes de corregirlo.'],
            ['screening', 'booking', 'despachado', 'El booking ya fue despachado: no admite correcciones del screening.'], ['screening', 'booking', 'cancelado', 'El booking está cancelado: no admite correcciones.'], ['screening', 'vuelo', 'cerrado', 'El vuelo está cerrado: reábralo antes de corregir.'], ['screening', 'vuelo', 'cancelado', 'El vuelo está cancelado: no admite correcciones.'],
            ['manifiesto', 'manifiesto', 'reemplazado', 'El manifiesto está reemplazado por una versión nueva: corrija la vigente.'], ['manifiesto', 'guia', 'despachada', 'La guía ya fue despachada: no admite correcciones.'], ['manifiesto', 'guia', 'cancelada', 'La guía está cancelada: no admite correcciones.'], ['manifiesto', 'vuelo', 'cerrado', 'El vuelo está cerrado: reábralo antes de corregir.'], ['manifiesto', 'vuelo', 'cancelado', 'El vuelo está cancelado: no admite correcciones.']] as [$o, $e, $c, $m]) {
            $this->regla($o, $e, $c, null, $m);
        }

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
    private function regla(string $objetivo, string $estadoDe, string $codigo, ?string $campo, string $mensaje): void
    {
        PuntoNoRetorno::firstOrCreate(
            ['entidad_objetivo' => $objetivo, 'entidad_estado' => $estadoDe, 'estado_bloqueante_id' => Estado::idDe($estadoDe, $codigo), 'campo' => $campo],
            ['descripcion' => $mensaje, 'estado_id' => Estado::idDe('punto_no_retorno', 'activo')],
        );
    }
}
