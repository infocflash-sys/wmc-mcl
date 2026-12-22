<?php

namespace App\Console\Commands;

use App\Console\Conciliacion\ConciliaBookings;
use App\Console\Conciliacion\ConciliaBultos;
use App\Console\Conciliacion\ConciliaLiquidacionesAereas;
use App\Console\Conciliacion\ConciliaHistorialReferencia;
use App\Console\Conciliacion\ConciliaHolds;
use App\Console\Conciliacion\ConciliaMaestros;
use App\Console\Conciliacion\ConciliaRecepciones;
use App\Console\Conciliacion\ConciliaManifiestos;
use App\Console\Conciliacion\ConciliaEmpresasTransporte;
use App\Console\Conciliacion\ConciliaFlete;
use App\Console\Conciliacion\ConciliaPedidosRetiro;
use App\Console\Conciliacion\ConciliaRetiros;
use App\Console\Conciliacion\ConciliaScreenings;
use App\Console\Conciliacion\ConciliaScreeningPorAwb;
use App\Console\Conciliacion\ConciliaTarifario;
use App\Console\Conciliacion\ConciliaTipoCargaGuias;
use App\Console\Conciliacion\ConciliaUlds;
use App\Console\Conciliacion\ConciliaClientesFicha;
use App\Console\Conciliacion\ConciliaTransporte;
use App\Console\Conciliacion\ConciliaUsuarios;
use App\Console\Conciliacion\ConciliaAlmacenAlertas;
use App\Console\Conciliacion\ConciliaAlmacenServicios;
use App\Console\Conciliacion\ConciliaAlmacenDocumentos;
use App\Console\Conciliacion\ConciliaAlmacenDespachos;
use App\Console\Conciliacion\ConciliaAlmacenRecibos;
use App\Console\Conciliacion\ConciliaCargosHistoricos;
use App\Console\Conciliacion\ConciliaUldDevoluciones;
use App\Console\Conciliacion\ConciliaK9;
use App\Console\Conciliacion\ConciliaOrdenesEntrega;
use App\Console\Conciliacion\ConciliaAlmacenTarifario;
use App\Console\Conciliacion\ConciliaServiciosTarifario;
use App\Console\Conciliacion\ConciliaAviancaLiquidaciones;
use App\Console\Conciliacion\ConciliaAviancaOperacion;
use App\Console\Conciliacion\ConciliaVuelos;
use App\Console\Conciliacion\Contexto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/*
 * COMANDO `php artisan conciliar:referencia [--ensayo]`: pasa los datos reales de la referencia (tablas de replica `*_firebase`,
 * ya cargadas en la base local) a las tablas diseñadas que usan las pantallas, en este orden: clientes → vuelos → bookings y
 * guias → recepciones → bultos → holds. Solo lee la base local (0 lecturas a Firebase).
 * Es IDEMPOTENTE (cada fila guarda su `origen_id`): repetirlo no duplica nada y completa lo que falte. Con `--ensayo` todo
 * ocurre dentro de una transaccion que se deshace al final: sirve para ver los numeros y los pendientes antes de grabar.
 * Cada tabla tocada deja UNA fila en la auditoria (evento `conciliar`) con el resumen; las filas creadas son en bloque y
 * se identifican por su `origen_id`.
 */
class ConciliarReferencia extends Command
{
    protected $signature = 'conciliar:referencia {--ensayo : Hace todo y lo deshace al final (solo informa)}';

    protected $description = 'Pasa los datos reales de la replica de Firebase a las tablas diseñadas (idempotente).';

    /** Ejecuta las etapas dentro de una transaccion y informa el resumen. */
    public function handle(): int
    {
        ini_set('memory_limit', '2G');
        $ensayo = (bool) $this->option('ensayo');
        DB::beginTransaction();
        try {
            $corridaId = DB::table('conciliacion_corridas')->insertGetId([
                'modo' => $ensayo ? 'ensayo' : 'definitiva', 'iniciada_en' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $ctx = new Contexto($corridaId);
            $maestros = new ConciliaMaestros($ctx);
            $vuelos = new ConciliaVuelos($ctx, $maestros);
            foreach ([
                'clientes' => function () use ($maestros, $ctx) { $maestros->clientes(); $maestros->clientesDeCargos(); (new ConciliaClientesFicha($ctx))->ejecutar(); }, 'vuelos' => fn () => $vuelos->ejecutar(),
                'bookings y guias' => fn () => (new ConciliaBookings($ctx, $vuelos))->ejecutar(),
                'tipo de carga de guias' => fn () => (new ConciliaTipoCargaGuias($ctx))->ejecutar(),
                'recepciones' => fn () => (new ConciliaRecepciones($ctx))->ejecutar(),
                'bultos' => fn () => (new ConciliaBultos($ctx))->ejecutar(), 'holds' => fn () => (new ConciliaHolds($ctx))->ejecutar(),
                'retiros' => fn () => (new ConciliaRetiros($ctx))->ejecutar(),
                'manifiestos y splits' => fn () => (new ConciliaManifiestos($ctx))->ejecutar(),
                'pedidos de retiro' => fn () => (new ConciliaPedidosRetiro($ctx))->ejecutar(),
                'screenings' => fn () => (new ConciliaScreenings($ctx))->ejecutar(),
                'screening por awb' => fn () => (new ConciliaScreeningPorAwb($ctx))->ejecutar(),
                'transporte' => fn () => (new ConciliaTransporte($ctx))->ejecutar(),
                'usuarios' => fn () => (new ConciliaUsuarios($ctx))->ejecutar(),
                'empresas de transporte' => fn () => (new ConciliaEmpresasTransporte($ctx))->ejecutar(),
                'flete aereo' => fn () => (new ConciliaFlete($ctx))->ejecutar(),
                'tarifario' => fn () => (new ConciliaTarifario($ctx))->ejecutar(),
                'cargos historicos' => fn () => (new ConciliaCargosHistoricos($ctx))->ejecutar(),
                'liquidaciones aereas' => fn () => (new ConciliaLiquidacionesAereas($ctx))->ejecutar(),
                'historial referencia' => fn () => (new ConciliaHistorialReferencia($ctx))->ejecutar(),
                'ulds' => fn () => (new ConciliaUlds($ctx))->ejecutar(),
                'recibos de almacen' => fn () => (new ConciliaAlmacenRecibos($ctx))->ejecutar(),
                'despachos de almacen' => fn () => (new ConciliaAlmacenDespachos($ctx))->ejecutar(),
                'documentos de almacen' => fn () => (new ConciliaAlmacenDocumentos($ctx))->ejecutar(),
                'alertas de almacenaje' => fn () => (new ConciliaAlmacenAlertas($ctx))->ejecutar(),
                'servicios de bodega' => fn () => (new ConciliaAlmacenServicios($ctx))->ejecutar(),
                'devoluciones de uld' => fn () => (new ConciliaUldDevoluciones($ctx))->ejecutar(),
                'k9' => fn () => (new ConciliaK9($ctx))->ejecutar(),
                'ordenes de entrega' => fn () => (new ConciliaOrdenesEntrega($ctx))->ejecutar(),
                'almacen tarifario' => fn () => (new ConciliaAlmacenTarifario($ctx))->ejecutar(),
                'servicios tarifario' => fn () => (new ConciliaServiciosTarifario($ctx))->ejecutar(),
                'avianca operacion' => fn () => (new ConciliaAviancaOperacion($ctx))->ejecutar(),
                'avianca liquidaciones' => fn () => (new ConciliaAviancaLiquidaciones($ctx))->ejecutar(),
            ] as $etapa => $accion) {
                $inicio = microtime(true);
                $accion();
                $this->line(sprintf('  %-18s %5.1f s', $etapa, microtime(true) - $inicio));
            }
            $ctx->volcarPendientes();
            $this->cerrarCorrida($ctx, $corridaId, $ensayo);
            $this->informar($ctx);
            $ensayo ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        $this->info($ensayo ? 'ENSAYO terminado: no se grabo nada.' : 'Conciliacion grabada.');

        return self::SUCCESS;
    }

    /** Guarda el resumen en la corrida y deja una fila de auditoria por tabla que recibio filas. */
    private function cerrarCorrida(Contexto $ctx, int $corridaId, bool $ensayo): void
    {
        DB::table('conciliacion_corridas')->where('id', $corridaId)->update(['terminada_en' => now(), 'resumen' => json_encode($ctx->resumen)]);
        if ($ensayo) {
            return;
        }
        foreach ($ctx->resumen as $tabla => $datos) {
            if (($datos['creadas'] ?? 0) > 0) {
                DB::table('auditoria_movimientos')->insert([
                    'usuario_id' => null, 'evento' => 'conciliar', 'entidad' => $tabla, 'entidad_id' => null,
                    'valores_nuevos' => json_encode(['corrida_id' => $corridaId] + $datos), 'motivo' => 'Conciliacion de datos reales de la referencia',
                    'ruta' => 'artisan conciliar:referencia', 'created_at' => now(),
                ]);
            }
        }
    }

    /** Muestra el resumen por tabla: creadas, ya existian y pendientes por motivo. */
    private function informar(Contexto $ctx): void
    {
        foreach ($ctx->resumen as $tabla => $datos) {
            $this->line("<info>{$tabla}</info>: " . json_encode($datos, JSON_UNESCAPED_UNICODE));
        }
    }
}
