<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * PORTAL DE CLIENTES: permisos de carga propia (booking, guia individual y guia masiva) marcados como externos y
 * entregados al rol `cliente`. Todo lo cargado queda limitado a su cliente por el filtro global. Idempotente; correr
 * despues de ClientesExternosSeeder.
 */
class PortalClientesSeeder extends Seeder
{
    /** Registra los permisos, los marca como externos y los da al rol cliente. */
    public function run(): void
    {
        $permisos = [
            'portal.bookings.crear' => 'Crear bookings propios y entrar a «Mi carga» (cliente externo)',
            'portal.guias.crear' => 'Cargar guías individuales en sus bookings (cliente externo)',
            'portal.guias.masivo' => 'Cargar guías en lote pegando las líneas en pantalla (cliente externo)',
            'portal.documentos.subir' => 'Subir documentos de sus guías (certificado de screening, 7512, HAWB...) (cliente externo)',
        ];
        RegistradorPermisos::registrar('portal', 'Portal de clientes', 'activo', $permisos);
        DB::table('permisos')->whereIn('codigo', array_keys($permisos))->update(['externo' => true]);
        RegistradorPermisos::conceder('cliente', array_keys($permisos));
    }
}
