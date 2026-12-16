<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE ULD: pasa los tipos (`uld_tipos`), las ULD armadas (`uld_armado_ulds`) y las guias que llevan (la lista de texto
 * `awb_numbers` + las lineas con piezas/kilos de AV) a las tablas relacionales. Una ULD sin vuelo conciliado, o un numero repetido
 * en el mismo vuelo, queda en pendientes. Un AWB que no corresponde a una guia de ese vuelo tambien (no se inventan guias).
 * Los kilos por guia solo existen para las ULD importadas de AV; en el resto quedan en blanco (la referencia no los guardaba).
 */
class ConciliaUlds
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Tipos, luego ULD, luego guias de cada ULD. */
    public function ejecutar(): void
    {
        $this->tipos();
        $this->ulds();
    }

    /** Tipos de ULD del catalogo de la referencia (se agrega al existente por codigo + cubierta). */
    private function tipos(): void
    {
        $filas = [];
        foreach (DB::table('uld_tipos')->get() as $t) {
            $ya = DB::table('aereo_uld_tipos')->where(['codigo' => $t->tipo, 'cubierta' => $t->conf])->first();
            if ($ya) {
                if (! $ya->origen_id) {
                    DB::table('aereo_uld_tipos')->where('id', $ya->id)->update(['origen_id' => $t->id_origen, 'peso_maximo_kg' => (int) $t->max_peso_kg, 'tara_kg' => (int) $t->tara_kg]);
                }
                $this->ctx->contar('aereo_uld_tipos', 'ya_existian');
                continue;
            }
            $filas[] = ['codigo' => substr($t->tipo, 0, 10), 'cubierta' => $t->conf, 'peso_maximo_kg' => (int) $t->max_peso_kg, 'tara_kg' => (int) $t->tara_kg, 'estado_id' => $this->ctx->estado('uld_tipo', 'activo'), 'origen_id' => $t->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('aereo_uld_tipos', $filas);
    }

    /** ULD armadas y sus guias. */
    private function ulds(): void
    {
        $vuelos = $this->ctx->mapaDe('aereo_vuelos');
        $existentes = $this->ctx->mapaDe('aereo_ulds');
        $tipos = DB::table('aereo_uld_tipos')->get()->keyBy(fn ($t) => $t->codigo . '|' . $t->cubierta);
        $filas = [];
        $vistos = [];
        foreach (DB::table('uld_armado_ulds')->orderBy('id')->get() as $u) {
            if (isset($existentes[$u->id_origen])) {
                $this->ctx->contar('aereo_ulds', 'ya_existian');
                continue;
            }
            $vueloId = $vuelos[$u->vuelo_id_origen] ?? null;
            $tipo = $tipos[$u->tipo . '|' . $u->conf] ?? null;
            $numero = strtoupper(trim((string) $u->uld_numero));
            if (! $vueloId || ! $tipo || $numero === '') {
                $this->ctx->pendiente('uld', $u->id_origen, 'uld_sin_vuelo_o_tipo', 'Vuelo, tipo o numero de ULD sin resolver.');
                continue;
            }
            if (isset($vistos[$vueloId . '|' . $numero])) {
                $this->ctx->pendiente('uld', $u->id_origen, 'uld_numero_repetido', "ULD {$numero} repetida en el vuelo.");
                continue;
            }
            $vistos[$vueloId . '|' . $numero] = true;
            $filas[] = [
                'vuelo_id' => $vueloId, 'uld_tipo_id' => $tipo->id, 'numero' => substr($numero, 0, 30), 'destino' => $u->destino ? substr($u->destino, 0, 10) : null,
                'peso_bruto_manual_kg' => $u->gross_peso_manual, 'notas' => $u->notas ? substr($u->notas, 0, 500) : null,
                'estado_id' => $this->ctx->estado('uld', $u->estado === 'closed' ? 'cerrada' : 'abierta'), 'origen_id' => $u->id_origen, 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('aereo_ulds', $filas, 500);
        $this->guias();
    }

    /** Guias de cada ULD conciliada (por AWB dentro del vuelo de la ULD). */
    private function guias(): void
    {
        $ulds = DB::table('aereo_ulds')->whereNotNull('origen_id')->pluck('vuelo_id', 'origen_id');
        $uldIds = $this->ctx->mapaDe('aereo_ulds');
        $yaCargadas = DB::table('aereo_uld_guias')->selectRaw("concat(uld_id,'|',guia_id) k")->pluck('k')->flip();
        $guias = DB::table('aereo_guias as g')->join('aereo_bookings as b', 'b.id', '=', 'g.booking_id')->get(['g.id', 'g.awb_normalizado', 'b.vuelo_id'])
            ->groupBy(fn ($g) => $g->vuelo_id . '|' . $g->awb_normalizado);
        $lineas = DB::table('uld_armado_ulds_av_lineas as l')->join('uld_armado_ulds as u', 'u.id', '=', 'l.padre_id')->get(['u.id_origen', 'l.awb_numero', 'l.piezas', 'l.peso_kg'])
            ->groupBy(fn ($l) => $l->id_origen . '|' . preg_replace('/\D/', '', $l->awb_numero));
        $filas = [];
        foreach (DB::table('uld_armado_ulds')->whereNotNull('awb_numbers')->get(['id_origen', 'awb_numbers']) as $u) {
            $uldId = $uldIds[$u->id_origen] ?? null;
            if (! $uldId) {
                continue;
            }
            foreach ((array) json_decode((string) $u->awb_numbers, true) as $awb) {
                $digitos = preg_replace('/\D/', '', (string) $awb);
                $guia = ($guias[$ulds[$u->id_origen] . '|' . $digitos] ?? null)?->first();
                if (! $guia) {
                    $this->ctx->pendiente('uld_guia', $u->id_origen . '|' . $digitos, 'uld_awb_sin_guia', "AWB {$awb} de la ULD sin guia en el vuelo.");
                    continue;
                }
                if (isset($yaCargadas[$uldId . '|' . $guia->id])) {
                    $this->ctx->contar('aereo_uld_guias', 'ya_existian');
                    continue;
                }
                $yaCargadas[$uldId . '|' . $guia->id] = true;
                $l = ($lineas[$u->id_origen . '|' . $digitos] ?? null)?->first();
                $filas[] = ['uld_id' => $uldId, 'guia_id' => $guia->id, 'piezas' => $l?->piezas, 'peso_kg' => $l?->peso_kg, 'es_activa' => 1, 'estado_id' => $this->ctx->estado('uld_guia', 'activa'),
                    'origen_id' => substr($u->id_origen . '|' . $digitos, 0, 60), 'created_at' => now(), 'updated_at' => now()];
            }
        }
        $this->ctx->insertar('aereo_uld_guias', $filas, 500);
    }
}
