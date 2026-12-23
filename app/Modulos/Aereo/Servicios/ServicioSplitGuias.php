<?php

namespace App\Modulos\Aereo\Servicios;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Modulos\Aereo\Modelos\Bulto;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Recepcion;
use App\Nucleo\Auditoria\ServicioAuditoria;
use App\Nucleo\Estados\Estado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * REPARTO DE UN SPLIT ENTRE SUS TRAMOS (funcion `onBookingSplitChanged` de MCL). Una guia de primera pata llega fisicamente una
 * sola vez y se cuenta una sola vez; cuando esta partida en varios tramos (padre + hijas) los bultos contados se reparten entre
 * las recepciones de cada tramo. Reglas de calculo en PlanSplit. Aqui: busqueda de la familia, de la recepcion madre, creacion de las
 * recepciones que falten (con su WR), movimiento de bultos y marca `split_repartido_en` (una guia ya repartida no se reparte de nuevo).
 * Un split que no se puede repartir NO rompe el guardado: se registra y se sigue. Nunca se borra nada: los bultos solo cambian de recepcion.
 */
class ServicioSplitGuias
{
    /** Tramos de la familia de la guia (padre primero, luego las hijas por id); vacio si no es una guia partida. */
    public function familia(Guia $guia): array
    {
        $padre = $guia->split_desde_id ? Guia::withoutGlobalScopes()->find($guia->split_desde_id) : ($guia->es_split ? $guia : null);
        if (! $padre) {
            return [];
        }
        $hijas = Guia::withoutGlobalScopes()->where('split_desde_id', $padre->id)->orderBy('id')->get();

        return $hijas->isEmpty() ? [] : array_merge([$padre], $hijas->all());
    }

    /** Familia de la guia solo si todavia NO se repartio (mientras tanto la carga se cuenta junta); vacio en cualquier otro caso. */
    public function familiaPorRepartir(Guia $guia): array
    {
        $familia = $this->familia($guia);
        $repartida = $familia && Recepcion::withoutGlobalScopes()->whereIn('guia_id', array_map(fn ($g) => $g->id, $familia))->whereNotNull('split_repartido_en')->exists();

        return $repartida ? [] : $familia;
    }

    /** Intenta repartir; devuelve null si no corresponde (no es split o ya repartido) o el resultado ['ok'...]. Nunca lanza. */
    public function intentar(Guia $guia): ?array
    {
        try {
            return $this->repartir($guia);
        } catch (\Throwable $e) {
            Log::warning('Reparto de split fallido: ' . $e->getMessage(), ['guia_id' => $guia->id]);

            return ['ok' => false, 'error' => $e->getMessage(), 'avisos' => [], 'tramos' => []];
        }
    }

    /** Reparto completo de la familia de la guia dentro de una transaccion. */
    private function repartir(Guia $guia): ?array
    {
        $familia = $this->familia($guia);
        if (count($familia) < 2) {
            return null;
        }
        $ids = array_map(fn ($g) => $g->id, $familia);
        $recepciones = Recepcion::withoutGlobalScopes()->whereIn('guia_id', $ids)->where('estado_id', '!=', Estado::idDe('recepcion', 'cancelada'))->get();
        if ($recepciones->contains(fn ($r) => $r->split_repartido_en)) {
            return null;   // una guia ya repartida no se vuelve a repartir
        }
        $madre = $recepciones->sortByDesc(fn ($r) => Bulto::where('recepcion_id', $r->id)->count())->first();
        $bultoIds = $madre ? Bulto::where('recepcion_id', $madre->id)->orderBy('numero_pieza')->orderBy('id')->pluck('id')->all() : [];
        $conBultos = $recepciones->where('id', '!=', $madre?->id)->filter(fn ($r) => Bulto::where('recepcion_id', $r->id)->exists());
        if ($conBultos->isNotEmpty()) {
            return ['ok' => false, 'error' => 'Otra recepción de la familia ya tiene bultos contados: no se reparte para no mezclar numeraciones.', 'avisos' => [], 'tramos' => []];
        }
        $tramos = array_map(fn ($g) => ['guia_id' => $g->id, 'awb' => $g->awb_normalizado, 'piezas' => (int) $g->piezas_declaradas, 'peso' => (float) $g->peso_bruto_kg], $familia);
        $plan = PlanSplit::calcular($tramos, $bultoIds);
        if (! $plan['ok']) {
            return $plan;
        }
        DB::transaction(fn () => $this->aplicar($plan, $madre, $recepciones->keyBy('guia_id'), $familia[0]));

        return $plan;
    }

    /** Escribe el plan: primero los tramos que NO son la madre (destino distinto, sin choque de numeracion) y al final la madre. */
    private function aplicar(array $plan, Recepcion $madre, $porGuia, Guia $padre): void
    {
        $ahora = now();
        $orden = collect($plan['tramos'])->sortBy(fn ($t) => ($porGuia[$t['guia_id']]->id ?? 0) === $madre->id ? 1 : 0)->values();
        foreach ($orden as $t) {
            $rec = $porGuia[$t['guia_id']] ?? Recepcion::create([
                'guia_id' => $t['guia_id'], 'tipo_carga_id' => $madre->tipo_carga_id, 'empresa_transporte_id' => $madre->empresa_transporte_id,
                'estado_id' => Estado::idDe('recepcion', 'en_fisica'), 'creada_desde_split_de_id' => $madre->id,
            ]);
            $wr = $rec->numero_warehouse ?: Numeracion::tomar('warehouse');
            foreach ($t['bultos'] as $b) {
                // Se escribe directo (sin un registro de auditoria por bulto): el movimiento completo queda en UN registro resumen.
                DB::table('aereo_bultos')->where('id', $b['id'])->update([
                    'recepcion_id' => $rec->id, 'numero_pieza' => $b['numero'], 'peso_kg' => $t['peso_bulto'], 'peso_original' => $t['peso_bulto'],
                    'codigo_barras' => PlanSplit::codigoBarras($wr, $b['numero'], $t['piezas']), 'updated_at' => $ahora,
                ]);
            }
            DB::table('aereo_recepciones')->where('id', $rec->id)->update(['numero_warehouse' => $wr, 'split_repartido_en' => $ahora, 'updated_at' => $ahora]);
            $rec->refresh();
            $rec->admiteBultos() && $rec->completar();
        }
        ServicioAuditoria::registrar('split_repartido', 'aereo_guias', $padre->id, null, ['tramos' => $orden->map(fn ($t) => ['guia_id' => $t['guia_id'], 'piezas' => $t['piezas']])->all(), 'avisos' => $plan['avisos']]);
    }
}
