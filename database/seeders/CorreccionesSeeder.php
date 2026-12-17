<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Correcciones\PuntoNoRetorno;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/**
 * Correccion controlada: estados de las reglas, puntos de no retorno iniciales y permisos.
 * Idempotente y sin pisar lo que el administrador cambio. Las correcciones son solo para el administrador
 * (el operador y el gerente no reciben estos permisos).
 */
class CorreccionesSeeder extends Seeder
{
    /**
     * Declara los estados de las reglas, siembra los puntos de no retorno iniciales y registra los
     * permisos de correccion (solo el administrador los recibe).
     */
    public function run(): void
    {
        DeclaradorEstados::declarar('punto_no_retorno', ['activo' => 'Activo', 'inactivo' => 'Inactivo'], [['activo', 'inactivo'], ['inactivo', 'activo']]);

        // [objetivo, de quien se mira el estado, estado bloqueante, mensaje]
        $reglas = [
            ['guia', 'guia', 'despachada', 'La guía ya fue despachada: deshaga el despacho antes de corregirla.'],
            ['guia', 'guia', 'cancelada', 'La guía está cancelada: no admite correcciones.'],
            ['guia', 'vuelo', 'cerrado', 'El vuelo está cerrado: reábralo antes de corregir sus guías.'],
            ['guia', 'vuelo', 'cancelado', 'El vuelo está cancelado: no admite correcciones.'],
            ['booking', 'booking', 'despachado', 'El booking ya fue despachado: no admite correcciones.'],
            ['booking', 'booking', 'cancelado', 'El booking está cancelado: no admite correcciones.'],
            ['booking', 'vuelo', 'cerrado', 'El vuelo está cerrado: reábralo antes de corregir sus bookings.'],
            ['booking', 'vuelo', 'cancelado', 'El vuelo está cancelado: no admite correcciones.'],
        ];
        foreach ($reglas as [$objetivo, $estadoDe, $codigo, $mensaje]) {
            PuntoNoRetorno::firstOrCreate(
                ['entidad_objetivo' => $objetivo, 'entidad_estado' => $estadoDe, 'estado_bloqueante_id' => Estado::idDe($estadoDe, $codigo), 'campo' => null],
                ['descripcion' => $mensaje, 'estado_id' => Estado::idDe('punto_no_retorno', 'activo')],
            );
        }

        RegistradorPermisos::registrar('administracion', 'Administracion', 'activo', [
            'administracion.puntos_no_retorno.ver' => 'Ver los puntos de no retorno',
            'administracion.puntos_no_retorno.crear' => 'Crear puntos de no retorno',
            'administracion.puntos_no_retorno.modificar' => 'Activar / desactivar puntos de no retorno',
        ]);
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', [
            'aereo.guias.corregir' => 'Corregir datos de una guía ya cargada (contingencia)',
            'aereo.guias.forzar_estado' => 'Forzar el estado de una guía fuera del circuito',
            'aereo.bookings.corregir' => 'Corregir datos de un booking ya cargado (contingencia)',
            'aereo.bookings.forzar_estado' => 'Forzar el estado de un booking fuera del circuito',
            'aereo.vuelos.corregir' => 'Corregir datos de un vuelo (contingencia)',
            'aereo.vuelos.forzar_estado' => 'Forzar el estado de un vuelo fuera del circuito',
            'aereo.recepciones.corregir' => 'Corregir datos de una recepción (contingencia)',
            'aereo.recepciones.forzar_estado' => 'Forzar el estado de una recepción fuera del circuito',
            'aereo.retiros.corregir' => 'Corregir datos de un retiro (contingencia)',
            'aereo.retiros.forzar_estado' => 'Forzar el estado de un retiro fuera del circuito',
            'aereo.pedidos_retiro.corregir' => 'Corregir datos de un pedido de retiro (contingencia)',
            'aereo.pedidos_retiro.forzar_estado' => 'Forzar el estado de un pedido de retiro fuera del circuito',
            'aereo.holds.corregir' => 'Corregir datos de un hold (contingencia)',
            'aereo.holds.forzar_estado' => 'Forzar el estado de un hold fuera del circuito',
            'aereo.screenings.corregir' => 'Corregir datos de un screening (contingencia)',
            'aereo.screenings.forzar_estado' => 'Forzar el estado de un screening fuera del circuito',
            'aereo.manifiestos.corregir' => 'Corregir datos de un manifiesto (contingencia)',
            'aereo.manifiestos.forzar_estado' => 'Forzar el estado de un manifiesto fuera del circuito',
        ]);
    }
}
