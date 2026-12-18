<?php

namespace Database\Seeders;

use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/**
 * Modulo MAESTROS: estados y transiciones de sus entidades, permisos y datos de referencia publicos.
 * Autocontenido e idempotente (no depende de editar los seeders de otros modulos).
 */
class MaestrosSeeder extends Seeder
{
    /**
     * Declara los estados y permisos de los maestros, los reparte por rol y carga los aeropuertos de
     * referencia con su zona horaria.
     */
    public function run(): void
    {
        // Estados y maquina de estados: activo <-> inactivo para los tres catalogos.
        foreach (['cliente', 'aerolinea', 'aeropuerto', 'cliente_contacto', 'cliente_direccion', 'cliente_parte'] as $entidad) {
            DeclaradorEstados::declarar($entidad, ['activo' => 'Activo', 'inactivo' => 'Inactivo'], [['activo', 'inactivo'], ['inactivo', 'activo']]);
        }

        // Permisos: ver / crear / modificar / cambiar_estado por catalogo (el administrador recibe todos).
        $permisos = [];
        foreach (['clientes' => 'clientes', 'aerolineas' => 'aerolíneas', 'aeropuertos' => 'aeropuertos'] as $recurso => $nombre) {
            $permisos["maestros.$recurso.ver"] = "Ver $nombre";
            $permisos["maestros.$recurso.crear"] = "Crear $nombre";
            $permisos["maestros.$recurso.modificar"] = "Modificar $nombre";
            $permisos["maestros.$recurso.cambiar_estado"] = "Activar / desactivar $nombre";
        }
        RegistradorPermisos::registrar('maestros', 'Maestros', 'activo', $permisos);

        // El gerente puede consultar los catalogos; el operador consulta aerolineas y aeropuertos.
        RegistradorPermisos::conceder('gerente', ['maestros.clientes.ver', 'maestros.aerolineas.ver', 'maestros.aeropuertos.ver']);
        RegistradorPermisos::conceder('operador', ['maestros.aerolineas.ver', 'maestros.aeropuertos.ver', 'maestros.clientes.ver']);

        // Aeropuertos de referencia (datos publicos de IATA y su zona horaria; no son datos del negocio).
        $aeropuertos = [
            ['MIA', 'Miami International Airport', 'Miami', 'US', 'America/New_York'],
            ['EZE', 'Ministro Pistarini (Ezeiza)', 'Buenos Aires', 'AR', 'America/Argentina/Buenos_Aires'],
            ['AEP', 'Aeroparque Jorge Newbery', 'Buenos Aires', 'AR', 'America/Argentina/Buenos_Aires'],
            ['BOG', 'El Dorado', 'Bogotá', 'CO', 'America/Bogota'],
            ['CLO', 'Alfonso Bonilla Aragón', 'Cali', 'CO', 'America/Bogota'],
            ['MVD', 'Carrasco', 'Montevideo', 'UY', 'America/Montevideo'],
        ];
        foreach ($aeropuertos as [$iata, $nombre, $ciudad, $pais, $zona]) {
            Aeropuerto::firstOrCreate(
                ['codigo_iata' => $iata],
                ['nombre' => $nombre, 'ciudad' => $ciudad, 'pais_codigo' => $pais, 'zona_horaria' => $zona, 'estado_id' => Estado::idDe('aeropuerto', 'activo')],
            );
        }
    }
}
