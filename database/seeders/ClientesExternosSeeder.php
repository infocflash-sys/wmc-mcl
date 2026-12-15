<?php

namespace Database\Seeders;

use App\Modulos\Administracion\Modelos\Rol;
use App\Nucleo\Acceso\RegistradorPermisos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Perfil unico de CLIENTES (acceso externo). Define el ambito del rol `cliente`, marca como "externos" los permisos
 * seguros para un cliente y se los da. Hoy un cliente solo CONSULTA lo suyo (el aislamiento lo garantiza el filtro
 * global por cliente de los modelos). Los permisos de carga/importacion se agregan en la fase "Portal de clientes".
 * Idempotente; ejecutar despues de los seeders de modulos (necesita que existan los permisos).
 */
class ClientesExternosSeeder extends Seeder
{
    /** Lo unico que un cliente puede hacer por ahora: ver sus vuelos, bookings, guias, recepciones y su ficha de empresa. */
    private const PERMISOS_EXTERNOS = [
        'aereo.vuelos.ver', 'aereo.bookings.ver', 'aereo.guias.ver', 'aereo.recepciones.ver', 'aereo.holds.ver', 'maestros.clientes.ver',
    ];

    /**
     * Fija el ambito del rol cliente, marca como externos los permisos seguros para un cliente y se
     * los otorga.
     */
    public function run(): void
    {
        // El ambito se fija con SQL directo a proposito: no es un cambio de negocio sino la definicion del perfil.
        DB::table('roles')->where('codigo', 'cliente')->update(['ambito' => 'cliente']);
        DB::table('permisos')->whereIn('codigo', self::PERMISOS_EXTERNOS)->update(['externo' => true]);

        // Descripcion clara del rol (si todavia tiene la generica de Fase 0).
        Rol::where('codigo', 'cliente')->where('descripcion', 'like', 'Acceso externo restringido%')
            ->update(['descripcion' => 'Usuario de un cliente: consulta solo la informacion de su propio cliente']);

        RegistradorPermisos::conceder('cliente', self::PERMISOS_EXTERNOS);
    }
}
