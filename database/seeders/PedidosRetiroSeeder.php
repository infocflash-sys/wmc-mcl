<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/** PEDIDOS DE RETIRO: estados (solicitado -> procesado; cancelar o reabrir con motivo) y permisos. Idempotente. */
class PedidosRetiroSeeder extends Seeder
{
    /** Declara los estados, transiciones y permisos del pedido de retiro. */
    public function run(): void
    {
        $estados = ['solicitado' => 'Solicitado', 'procesado' => 'Procesado', 'cancelado' => 'Cancelado'];
        DeclaradorEstados::declarar('pedido_retiro', $estados, [['solicitado', 'procesado']], false, ['cancelado']);
        DeclaradorEstados::declarar('pedido_retiro', $estados, [['solicitado', 'cancelado'], ['procesado', 'cancelado'], ['procesado', 'solicitado']], true, ['cancelado']);

        $permisos = [
            'aereo.pedidos_retiro.ver' => 'Ver pedidos de retiro de los clientes', 'aereo.pedidos_retiro.crear' => 'Cargar un pedido de retiro',
            'aereo.pedidos_retiro.modificar' => 'Modificar un pedido de retiro mientras esta solicitado y subir documentos',
            'aereo.pedidos_retiro.cambiar_estado' => 'Procesar, reabrir o cancelar un pedido de retiro',
        ];
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);
        RegistradorPermisos::conceder('gerente', ['aereo.pedidos_retiro.ver']);
        RegistradorPermisos::conceder('operador', array_keys($permisos));
    }
}
