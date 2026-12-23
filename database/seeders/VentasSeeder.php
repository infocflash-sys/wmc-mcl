<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use Illuminate\Database\Seeder;

/** VENTAS: modulo y permiso del panel de ventas para gerencia. Idempotente (el administrador lo recibe siempre). */
class VentasSeeder extends Seeder
{
    /** Registra el permiso y se lo da tambien al rol gerente. */
    public function run(): void
    {
        RegistradorPermisos::registrar('ventas', 'Ventas', 'activo', ['ventas.panel.ver' => 'Ver el panel de ventas (lo facturado por línea de negocio y por cliente)']);
        RegistradorPermisos::conceder('gerente', ['ventas.panel.ver']);
    }
}
