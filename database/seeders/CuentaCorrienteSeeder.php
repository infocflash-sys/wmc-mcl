<?php

namespace Database\Seeders;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/** CUENTA CORRIENTE Y COBRANZA: permisos de ver/exportar/emitir/anular recibos, estados de recibo y numeracion. Idempotente. */
class CuentaCorrienteSeeder extends Seeder
{
    /** Registra estados, numeracion y permisos (ver al operador; todo al gerente). */
    public function run(): void
    {
        foreach (['cc_recibo', 'cc_recibo_pago', 'cc_recibo_imputacion'] as $entidad) {
            DeclaradorEstados::declarar($entidad, ['vigente' => 'Vigente', 'anulado' => 'Anulado'], [['vigente', 'anulado']], true, ['anulado']);
        }
        Numeracion::firstOrCreate(['codigo' => 'cc_recibo'], ['nombre' => 'Recibo de cobranza', 'descripcion' => 'Número de los recibos con que los clientes pagan sus facturas.', 'prefijo' => 'R-',
            'longitud' => 8, 'siguiente_numero' => 1, 'estado_id' => Estado::idDe('numeracion', 'activo')]);
        RegistradorPermisos::registrar('cuenta_corriente', 'Cuenta corriente', 'activo', [
            'cuenta_corriente.ver' => 'Ver la cuenta corriente de los clientes (saldos y libro por cliente)',
            'cuenta_corriente.exportar' => 'Exportar la cuenta corriente a Excel y PDF',
            'cuenta_corriente.recibos.emitir' => 'Emitir recibos de cobranza e imputarlos a facturas',
            'cuenta_corriente.recibos.anular' => 'Anular un recibo (con motivo)',
        ]);
        RegistradorPermisos::conceder('operador', ['cuenta_corriente.ver']);
        RegistradorPermisos::conceder('gerente', ['cuenta_corriente.ver', 'cuenta_corriente.exportar', 'cuenta_corriente.recibos.emitir', 'cuenta_corriente.recibos.anular']);
    }
}
