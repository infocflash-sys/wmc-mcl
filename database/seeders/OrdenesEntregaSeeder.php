<?php

namespace Database\Seeders;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/** ORDEN DE ENTREGA (DO) y seguimiento del camion: estados, numeracion DO-xxxxxxx y permisos. Idempotente. */
class OrdenesEntregaSeeder extends Seeder
{
    /** Declara estados, transiciones, numeracion y permisos. */
    public function run(): void
    {
        DeclaradorEstados::declarar('orden_entrega', ['borrador' => 'Borrador', 'despachada' => 'Despachada'], [['borrador', 'despachada']], false, ['despachada']);
        foreach (['orden_entrega_guia', 'orden_entrega_uld'] as $e) {
            DeclaradorEstados::declarar($e, ['activa' => 'Activa', 'inactiva' => 'Quitada'], [['activa', 'inactiva']], true, ['inactiva']);
        }
        DeclaradorEstados::declarar('entrega_seguimiento', ['pendiente' => 'Pendiente', 'en_curso' => 'En curso', 'completado' => 'Completado'], [['pendiente', 'en_curso'], ['pendiente', 'completado'], ['en_curso', 'completado']], false, ['completado']);

        Numeracion::firstOrCreate(['codigo' => 'orden_entrega'], [
            'nombre' => 'Orden de entrega (DO)', 'descripcion' => 'Numero de las ordenes de entrega a la aerolinea.', 'prefijo' => 'DO-', 'longitud' => 7, 'siguiente_numero' => 1105, 'estado_id' => Estado::idDe('numeracion', 'activo'),
        ]);

        $permisos = ['aereo.ordenes_entrega.ver' => 'Ver las órdenes de entrega y su seguimiento', 'aereo.ordenes_entrega.modificar' => 'Crear órdenes de entrega, agregar/quitar guías y ULD, despachar y marcar hitos del camión'];
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);
        RegistradorPermisos::conceder('gerente', ['aereo.ordenes_entrega.ver']);
        RegistradorPermisos::conceder('operador', array_keys($permisos));
    }
}
