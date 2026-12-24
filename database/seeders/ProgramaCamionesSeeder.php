<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/** PROGRAMA DE CAMIONES: estados de sus entidades y permisos. Idempotente. */
class ProgramaCamionesSeeder extends Seeder
{
    /** Declara estados y permisos; operadores y gerentes ven el programa, solo operadores lo operan. */
    public function run(): void
    {
        DeclaradorEstados::declarar('trp_camion_dia', ['pedido' => 'Pedido', 'cancelado' => 'Cancelado'], [], false, ['cancelado']);
        DeclaradorEstados::declarar('trp_camion_dia', ['pedido' => 'Pedido', 'cancelado' => 'Cancelado'], [['pedido', 'cancelado']], true, ['cancelado']);
        DeclaradorEstados::declarar('trp_programa_envio', ['enviado' => 'Enviado'], [], false, ['enviado']);
        DeclaradorEstados::declarar('trp_programa_envio_camion', ['registrado' => 'Registrado'], [], false, ['registrado']);
        DeclaradorEstados::declarar('trp_aviso', ['emitido' => 'Emitido', 'resuelto' => 'Resuelto'], [['emitido', 'resuelto']], false, ['resuelto']);

        RegistradorPermisos::registrar('transporte', 'Transporte', 'activo', [
            'transporte.programa.ver' => 'Ver el programa de camiones del día, sus avisos y turnos',
            'transporte.programa.operar' => 'Pedir camiones, cambiarlos (con motivo) y enviar el pedido al proveedor',
        ]);
        RegistradorPermisos::conceder('operador', ['transporte.programa.ver', 'transporte.programa.operar']);
        RegistradorPermisos::conceder('gerente', ['transporte.programa.ver']);
    }
}
