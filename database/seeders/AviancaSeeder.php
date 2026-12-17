<?php

namespace Database\Seeders;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/** AVIANCA / TAMPA y KPI: estados, numeracion de liquidaciones y permisos. Idempotente. */
class AviancaSeeder extends Seeder
{
    /** Declara estados con sus transiciones (con y sin motivo), la numeracion y los permisos. */
    public function run(): void
    {
        $d = fn (string $e, array $est, array $libres, array $conMotivo, array $finales) => [
            DeclaradorEstados::declarar($e, $est, $libres, false, $finales), DeclaradorEstados::declarar($e, $est, $conMotivo, true, $finales),
        ];
        $d('avi_vuelo', ['abierto' => 'Abierto', 'despachado' => 'Despachado', 'cancelado' => 'Cancelado'], [['abierto', 'despachado']], [['abierto', 'cancelado'], ['despachado', 'abierto']], ['cancelado']);
        $d('avi_guia', ['activa' => 'Activa', 'retirada' => 'Retirada'], [], [['activa', 'retirada'], ['retirada', 'activa']], []);
        $d('avi_pallet_tag', ['activo' => 'Activo', 'duplicado' => 'Duplicado'], [], [['activo', 'duplicado'], ['duplicado', 'activo']], []);
        $d('avi_pallet_linea', ['vigente' => 'Vigente', 'corregida' => 'Corregida'], [['vigente', 'corregida']], [], ['corregida']);
        $d('avi_tarifa', ['vigente' => 'Vigente', 'reemplazada' => 'Reemplazada'], [['vigente', 'reemplazada']], [], ['reemplazada']);
        $d('avi_escalon', ['vigente' => 'Vigente', 'reemplazado' => 'Reemplazado'], [['vigente', 'reemplazado']], [], ['reemplazado']);
        $d('avi_liquidacion', ['borrador' => 'Borrador', 'revisada' => 'Revisada', 'emitida' => 'Emitida', 'anulada' => 'Anulada'], [['borrador', 'revisada'], ['revisada', 'emitida']],
            [['revisada', 'borrador'], ['borrador', 'anulada'], ['revisada', 'anulada'], ['emitida', 'anulada']], ['anulada']);
        $d('avi_liq_vuelo', ['incluido' => 'Incluido', 'excluido' => 'Excluido'], [], [['incluido', 'excluido']], ['excluido']);
        $d('avi_liq_linea', ['vigente' => 'Vigente', 'excluida' => 'Excluida'], [], [['vigente', 'excluida']], ['excluida']);
        $d('avi_liq_cargo', ['vigente' => 'Vigente', 'anulado' => 'Anulado'], [], [['vigente', 'anulado']], ['anulado']);

        Numeracion::firstOrCreate(['codigo' => 'avi_liquidacion'], [
            'nombre' => 'Liquidación de handling Avianca/Tampa', 'descripcion' => 'Número de las liquidaciones de handling (continúa la serie AV-INV de la referencia).', 'prefijo' => 'AV-INV-',
            'longitud' => 5, 'siguiente_numero' => 30, 'estado_id' => Estado::idDe('numeracion', 'activo'),
        ]);

        RegistradorPermisos::registrar('avianca', 'Avianca / Tampa', 'activo', [
            'avianca.operacion.ver' => 'Ver vuelos, guías y etiquetas de pallet de handling', 'avianca.operacion.operar' => 'Cargar vuelos, guías y etiquetas; despachar vuelos',
            'avianca.tarifas.ver' => 'Ver las tarifas de handling', 'avianca.tarifas.gestionar' => 'Crear una tarifa nueva (la anterior queda reemplazada)',
            'avianca.liquidaciones.ver' => 'Ver las liquidaciones de handling', 'avianca.liquidaciones.generar' => 'Generar y corregir borradores de liquidación',
            'avianca.liquidaciones.aprobar' => 'Revisar, emitir y reabrir liquidaciones', 'avianca.liquidaciones.anular' => 'Anular una liquidación (con motivo)',
        ]);
        RegistradorPermisos::registrar('kpi', 'KPI y costos', 'activo', ['kpi.tableros.ver' => 'Ver los tableros de KPI (tiempos, metas y costos)']);
        RegistradorPermisos::conceder('operador', ['avianca.operacion.ver', 'avianca.operacion.operar', 'avianca.liquidaciones.ver', 'avianca.liquidaciones.generar', 'kpi.tableros.ver']);
        RegistradorPermisos::conceder('gerente', ['avianca.operacion.ver', 'avianca.tarifas.ver', 'avianca.tarifas.gestionar', 'avianca.liquidaciones.ver', 'avianca.liquidaciones.aprobar',
            'avianca.liquidaciones.anular', 'kpi.tableros.ver']);
    }
}
