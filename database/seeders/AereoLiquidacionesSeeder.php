<?php

namespace Database\Seeders;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** LIQUIDACION AEREA: estados, numeraciones (continuan las de la referencia), transicion de cargo facturado -> pendiente y permisos. Idempotente. */
class AereoLiquidacionesSeeder extends Seeder
{
    /** Declara estados con y sin motivo, numeraciones y permisos. */
    public function run(): void
    {
        $d = fn (string $e, array $est, array $libres, array $conMotivo, array $finales) => [
            DeclaradorEstados::declarar($e, $est, $libres, false, $finales), DeclaradorEstados::declarar($e, $est, $conMotivo, true, $finales),
        ];
        $d('aereo_liquidacion', ['borrador' => 'Borrador', 'emitida' => 'Emitida', 'cobrada' => 'Cobrada', 'anulada' => 'Anulada'], [['borrador', 'emitida'], ['emitida', 'cobrada']],
            [['borrador', 'anulada'], ['emitida', 'anulada'], ['cobrada', 'emitida']], ['anulada']);
        $d('aereo_nota_credito', ['emitida' => 'Emitida', 'anulada' => 'Anulada'], [], [['emitida', 'anulada']], ['anulada']);
        $d('aereo_cobro', ['vigente' => 'Vigente', 'anulado' => 'Anulado'], [], [['vigente', 'anulado']], ['anulado']);
        // Al anular una liquidacion emitida sus cargos facturados vuelven a pendiente (con motivo): antes "facturado" era final.
        $cargo = ['pendiente' => 'Pendiente de facturar', 'facturado' => 'Facturado', 'descartado' => 'Descartado'];
        DeclaradorEstados::declarar('cargo', $cargo, [['facturado', 'pendiente']], true, ['descartado']);
        Estado::where('entidad', 'cargo')->where('codigo', 'facturado')->update(['es_final' => false]);

        // Las series continuan las de la referencia (C0000031767 y NC-60 fueron los ultimos usados alla).
        $ultima = (int) ltrim((string) substr((string) DB::table('fact_facturas')->max('factura_numero'), 1), '0');
        Numeracion::firstOrCreate(['codigo' => 'aereo_liquidacion'], ['nombre' => 'Liquidación aérea', 'descripcion' => 'Número de las liquidaciones de carga aérea (una por cliente y vuelo).', 'prefijo' => 'C',
            'longitud' => 10, 'siguiente_numero' => max($ultima, 31767) + 1, 'estado_id' => Estado::idDe('numeracion', 'activo')]);
        Numeracion::firstOrCreate(['codigo' => 'aereo_nota_credito'], ['nombre' => 'Nota de crédito aérea', 'descripcion' => 'Número de las notas de crédito de liquidaciones aéreas.', 'prefijo' => 'NC-',
            'longitud' => 2, 'siguiente_numero' => 61, 'estado_id' => Estado::idDe('numeracion', 'activo')]);

        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', [
            'aereo.liquidaciones.ver' => 'Ver las liquidaciones aéreas y lo pendiente de liquidar', 'aereo.liquidaciones.generar' => 'Armar una liquidación con los cargos pendientes de un cliente y vuelo',
            'aereo.liquidaciones.aprobar' => 'Emitir una liquidación', 'aereo.liquidaciones.cobrar' => 'Registrar o anular un cobro (con motivo)',
            'aereo.liquidaciones.anular' => 'Anular una liquidación (con motivo)', 'aereo.liquidaciones.notas' => 'Emitir o anular notas de crédito',
        ]);
        RegistradorPermisos::conceder('operador', ['aereo.liquidaciones.ver', 'aereo.liquidaciones.generar']);
        RegistradorPermisos::conceder('gerente', ['aereo.liquidaciones.ver', 'aereo.liquidaciones.aprobar', 'aereo.liquidaciones.cobrar', 'aereo.liquidaciones.anular', 'aereo.liquidaciones.notas']);
    }
}
