<?php

namespace App\Console\Conciliacion;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE VUELOS: pasa `aereo_vuelos_firebase` (746) a `aereo_vuelos` aplicando las reglas del diseño propio:
 * origen siempre Miami (la referencia solo guarda destinos), fechas en UTC (la referencia las trae sin zona: se toman como
 * hora de Miami), el corte nunca posterior a la salida, y un solo vuelo por aerolinea+numero+salida (los repetidos se
 * fusionan en el primero y se anota). Nada se descarta: lo dudoso se normaliza y queda en `conciliacion_pendientes`.
 */
class ConciliaVuelos
{
    /** Recibe el contexto y el conciliador de maestros (aerolineas y aeropuertos bajo demanda). */
    public function __construct(private Contexto $ctx, private ConciliaMaestros $maestros)
    {
    }

    /** Estado del vuelo propio segun lo que informa la referencia (`vuelo_estado` manda; sin el, `estado`). */
    private function estadoVuelo(object $v): string
    {
        return match (true) {
            $v->vuelo_estado === 'dispatched' => 'cerrado',
            $v->vuelo_estado === 'in_progress' => 'en_proceso',
            $v->estado === 'draft' => 'borrador',
            default => 'abierto',
        };
    }

    /** Fecha de corte en UTC: un dia sin hora se toma al final de ese dia; nunca puede ser posterior a la salida. */
    private function corte(object $v, string $salida): ?string
    {
        $texto = trim((string) $v->cutoff_fecha_hora);
        if ($texto === '') {
            return null;
        }
        $utc = Normaliza::fechaUtc($texto);
        if ($utc === null) {
            $this->ctx->pendiente('vuelo', $v->id_origen, 'corte_irreconocible', 'Texto original: ' . $texto);

            return null;
        }
        if (Normaliza::soloFecha($texto)) {
            $utc = Carbon::parse($texto, Normaliza::ZONA_OPERATIVA)->endOfDay()->utc()->format('Y-m-d H:i:s');
        }
        if ($utc > $salida) {
            $this->ctx->pendiente('vuelo', $v->id_origen, 'corte_posterior_a_salida', "Corte {$utc} > salida {$salida}: se deja sin corte.");

            return null;
        }

        return $utc;
    }

    /** Recorre los vuelos de la referencia y crea los que faltan; los duplicados se fusionan en el existente. */
    public function ejecutar(): void
    {
        $existentes = $this->ctx->mapaDe('aereo_vuelos');
        $mia = $this->maestros->aeropuertoId('MIA');
        foreach (DB::table('aereo_vuelos_firebase')->orderBy('id')->get() as $v) {
            if (isset($existentes[$v->id_origen])) {
                $this->ctx->contar('aereo_vuelos', 'ya_existian');
                continue;
            }
            $aerolinea = $this->maestros->aerolineaId($v->aerolinea, $v->id_origen);
            $numero = substr(trim((string) $v->vuelo_numero) ?: 'S/N', 0, 12);
            $iata = Normaliza::destino($v->destinos);
            if ($iata === null) {
                $this->ctx->pendiente('vuelo', $v->id_origen, 'sin_destino', 'Destinos originales: ' . $v->destinos);
                $iata = 'ZZZ';
            }
            $salida = Normaliza::fechaUtc($v->vuelo_fecha_hora);
            if ($salida === null) {
                $this->ctx->pendiente('vuelo', $v->id_origen, 'salida_sin_fecha', 'Se usa la fecha de creacion. Original: ' . json_encode($v->vuelo_fecha_hora));
                $salida = Carbon::parse($v->creado_en ?? $v->created_at)->format('Y-m-d H:i:s');
            } elseif (Normaliza::soloFecha($v->vuelo_fecha_hora)) {
                $this->ctx->pendiente('vuelo', $v->id_origen, 'salida_sin_hora', 'La referencia solo trae la fecha: se toma 00:00 de Miami.');
            }
            $destino = $this->maestros->aeropuertoId($iata);
            $duplicado = DB::table('aereo_vuelos')->where(['aerolinea_id' => $aerolinea, 'numero_vuelo' => $numero, 'salida_programada' => $salida])->value('id');
            if ($duplicado !== null) {
                $this->ctx->aliasVuelos[$v->id_origen] = $duplicado;
                $this->ctx->pendiente('vuelo', $v->id_origen, 'vuelo_duplicado_fusionado', "Mismo vuelo {$numero} y salida {$salida}: se une al vuelo propio #{$duplicado}.");
                continue;
            }
            DB::table('aereo_vuelos')->insert([
                'aerolinea_id' => $aerolinea, 'numero_vuelo' => $numero, 'origen_aeropuerto_id' => $mia, 'destino_aeropuerto_id' => $destino,
                'salida_programada' => $salida, 'corte_documentos' => $this->corte($v, $salida), 'compartido' => (int) $v->compartido,
                'estado_id' => $this->ctx->estado('vuelo', $this->estadoVuelo($v)), 'origen_id' => $v->id_origen,
            ] + $this->ctx->sello());
            $this->ctx->contar('aereo_vuelos', 'creadas');
        }
    }

    /** Vuelo comodin donde cuelgan los bookings cuyo vuelo ya no existe en la referencia (55): conserva el dato y es facil de filtrar. */
    public function vueloSinVuelo(): int
    {
        $id = DB::table('aereo_vuelos')->where('origen_id', 'placeholder:sin-vuelo')->value('id');
        if ($id === null) {
            $id = DB::table('aereo_vuelos')->insertGetId([
                'aerolinea_id' => $this->maestros->aerolineaId(null), 'numero_vuelo' => 'SIN-VUELO',
                'origen_aeropuerto_id' => $this->maestros->aeropuertoId('MIA'), 'destino_aeropuerto_id' => $this->maestros->aeropuertoId('ZZZ'),
                'salida_programada' => '2000-01-01 00:00:00', 'estado_id' => $this->ctx->estado('vuelo', 'cerrado'),
                'origen_id' => 'placeholder:sin-vuelo',
            ] + $this->ctx->sello());
            $this->ctx->contar('aereo_vuelos', 'creadas');
        }

        return $id;
    }
}
