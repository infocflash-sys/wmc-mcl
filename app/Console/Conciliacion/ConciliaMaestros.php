<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE MAESTROS: pasa los clientes reales a `clientes` y entrega, bajo demanda, el id de la aerolinea y del
 * aeropuerto que necesita un vuelo (creandolos si no existen). Las aerolineas con nombre irreconocible (una direccion,
 * "Unknown"...) se agrupan en una aerolinea "Por definir" para no perder el vuelo; queda anotado como pendiente.
 */
class ConciliaMaestros
{
    /** Cache de aerolineas por clave canonica y de aeropuertos por IATA (evita consultar en cada vuelo). */
    private array $aerolineas = [];
    private array $aeropuertos = [];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Crea en `clientes` los clientes de la referencia que aun no estan (por `origen_id`); el codigo se arma del nombre y se desambigua. */
    public function clientes(): void
    {
        $existentes = $this->ctx->mapaDe('clientes');
        $codigos = DB::table('clientes')->pluck('codigo')->flip()->all();
        $filas = [];
        foreach (DB::table('clientes_firebase')->orderBy('id')->get() as $c) {
            if (isset($existentes[$c->id_origen])) {
                $this->ctx->contar('clientes', 'ya_existian');
                continue;
            }
            $codigo = $base = Normaliza::codigoCliente($c->nombre ?? '');
            for ($i = 2; isset($codigos[$codigo]); $i++) {
                $codigo = substr($base, 0, 21) . '-' . $i;       // dos clientes de nombre parecido no pueden compartir codigo
            }
            $codigos[$codigo] = true;
            $filas[] = [
                'codigo' => $codigo, 'nombre' => $c->nombre ?? $codigo, 'razon_social' => $c->nombre,
                'estado_id' => $this->ctx->estado('cliente', $c->activo === 0 ? 'inactivo' : 'activo'),
                'origen_id' => $c->id_origen,
            ] + $this->ctx->sello();
        }
        $this->ctx->insertar('clientes', $filas);
    }

    /**
     * Clientes que la referencia solo nombra en cargos de almacen/bodega (razon social sin ficha en airfreight_clients): se crean con ese
     * nombre para no dejar cargos huerfanos (decision del usuario, 2026-12-17). Idempotente: compara por nombre.
     */
    public function clientesDeCargos(): void
    {
        $existentes = DB::table('clientes')->pluck('id', 'nombre')->mapWithKeys(fn ($id, $n) => [mb_strtolower(trim($n)) => $id])->all();
        $codigos = DB::table('clientes')->pluck('codigo')->flip()->all();
        $filas = [];
        foreach (['almacen_facturacion_cargos', 'bodega_facturacion_cargos'] as $tabla) {
            foreach (DB::table($tabla)->whereNotNull('cliente_nombre')->distinct()->pluck('cliente_nombre') as $nombre) {
                $clave = mb_strtolower(trim($nombre));
                if ($clave === '' || isset($existentes[$clave])) {
                    continue;
                }
                $codigo = $base = Normaliza::codigoCliente($nombre);
                for ($i = 2; isset($codigos[$codigo]); $i++) {
                    $codigo = substr($base, 0, 21) . '-' . $i;
                }
                $codigos[$codigo] = $existentes[$clave] = true;
                $filas[] = ['codigo' => $codigo, 'nombre' => trim($nombre), 'razon_social' => trim($nombre), 'estado_id' => $this->ctx->estado('cliente', 'activo')] + $this->ctx->sello();
            }
        }
        $this->ctx->insertar('clientes', $filas);
    }

    /** Id de la aerolinea para el texto de la referencia (la crea si no existe). Texto irreconocible => aerolinea "Por definir". */
    public function aerolineaId(?string $texto, ?string $origenVuelo = null): int
    {
        $datos = Normaliza::aerolinea($texto);
        if ($datos === null) {
            $this->ctx->pendiente('vuelo', $origenVuelo, 'aerolinea_irreconocible', 'Texto original: ' . json_encode($texto, JSON_UNESCAPED_UNICODE));
            $datos = [null, null, 'Por definir (dato de origen no es una aerolínea)'];
        }
        [$iata, $prefijo, $nombre] = $datos;
        $clave = $iata ?? $nombre;
        if (! isset($this->aerolineas[$clave])) {
            $fila = $iata !== null ? DB::table('aerolineas')->where('codigo_iata', $iata)->first()
                : DB::table('aerolineas')->whereNull('codigo_iata')->where('nombre', $nombre)->first();
            $this->aerolineas[$clave] = $fila->id ?? DB::table('aerolineas')->insertGetId([
                'codigo_iata' => $iata, 'prefijo_awb' => $this->prefijoLibre($prefijo), 'nombre' => $nombre,
                'estado_id' => $this->ctx->estado('aerolinea', 'activo'),
            ] + $this->ctx->sello());
            $this->ctx->contar('aerolineas', $fila ? 'ya_existian' : 'creadas');
        }

        return $this->aerolineas[$clave];
    }

    /** El prefijo AWB es unico: si ya lo usa otra aerolinea (p. ej. dos nombres de un mismo handler) la nueva queda sin prefijo. */
    private function prefijoLibre(?string $prefijo): ?string
    {
        return $prefijo !== null && ! DB::table('aerolineas')->where('prefijo_awb', $prefijo)->exists() ? $prefijo : null;
    }

    /** Id del aeropuerto por IATA (lo crea con los datos conocidos; los codigos sin pais conocido quedan con pais vacio). */
    public function aeropuertoId(string $iata): int
    {
        if (! isset($this->aeropuertos[$iata])) {
            $id = DB::table('aeropuertos')->where('codigo_iata', $iata)->value('id');
            if ($id === null) {
                [$pais, $ciudad, $zona] = Normaliza::aeropuerto($iata);
                $id = DB::table('aeropuertos')->insertGetId([
                    'codigo_iata' => $iata, 'nombre' => $ciudad ? "{$ciudad} ({$iata})" : "{$iata} (por completar)", 'ciudad' => $ciudad,
                    'pais_codigo' => $pais, 'zona_horaria' => $zona, 'estado_id' => $this->ctx->estado('aeropuerto', 'activo'),
                ] + $this->ctx->sello());
                $this->ctx->contar('aeropuertos', 'creadas');
            }
            $this->aeropuertos[$iata] = $id;
        }

        return $this->aeropuertos[$iata];
    }
}
