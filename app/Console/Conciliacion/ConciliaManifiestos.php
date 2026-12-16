<?php

namespace App\Console\Conciliacion;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE MANIFIESTOS Y SPLITS: pasa los manifiestos de bolsas, sus splits y las lecturas de la referencia a las tablas
 * propias. Cada manifiesto se enlaza a su guia (booking de origen + AWB). La referencia solo conserva la ULTIMA version de cada
 * manifiesto, por eso entra como una sola fila (con su numero de version). Un evento "removed" anula la lectura `ok` anterior de
 * esa bolsa en ese split (queda con su motivo) y se guarda ademas el evento `retirado`. Los PDF/Excel originales viven en Firebase
 * Storage y no se descargan aqui.
 */
class ConciliaManifiestos
{
    private const RESULTADOS = ['ok' => 'ok', 'duplicate' => 'duplicado', 'not_found' => 'no_encontrado', 'removed' => 'retirado'];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Fecha de la referencia (UTC) o null. */
    private function fecha(?string $v): ?string
    {
        return Normaliza::fechaUtc($v);
    }

    /** Ejecuta las tres cargas en orden: manifiestos (con bolsas), splits y lecturas. */
    public function ejecutar(): void
    {
        $this->manifiestos();
        $this->splits();
        $this->escaneos();
    }

    /** Indice "bookingId|AWB" => id de guia. */
    private function indiceGuias(): array
    {
        $indice = [];
        foreach (DB::table('aereo_guias')->select('id', 'booking_id', 'awb_normalizado', 'awb_origen_normalizado')->cursor() as $g) {
            $indice["{$g->booking_id}|{$g->awb_normalizado}"] = $g->id;
            if ($g->awb_origen_normalizado) {
                $indice["{$g->booking_id}|{$g->awb_origen_normalizado}"] = $g->id;
            }
        }

        return $indice;
    }

    /** Crea los manifiestos que faltan y sus bolsas (todo el manifiesto o nada). */
    private function manifiestos(): void
    {
        $existentes = $this->ctx->mapaDe('aereo_manifiestos');
        $bookings = $this->ctx->mapaDe('aereo_bookings');
        $guias = $this->indiceGuias();
        foreach (DB::table('aereo_manifiestos_firebase')->orderBy('id')->get() as $m) {
            if (isset($existentes[$m->id_origen])) {
                $this->ctx->contar('aereo_manifiestos', 'ya_existian');
                continue;
            }
            $guiaId = $guias[($bookings[$m->booking_id_origen ?? ''] ?? 0) . '|' . Normaliza::awb($m->awb_numero)] ?? null;
            if ($guiaId === null) {
                $this->ctx->pendiente('manifiesto', $m->id_origen, 'manifiesto_sin_guia', "AWB {$m->awb_numero}: no hay guia propia enlazable; solo queda en la replica.");
                continue;
            }
            $id = DB::table('aereo_manifiestos')->insertGetId([
                'guia_id' => $guiaId, 'version' => max(1, (int) $m->version), 'archivo_nombre' => $m->fuente_archivo_nombre_archivo ? substr($m->fuente_archivo_nombre_archivo, 0, 190) : null,
                'subido_por' => $m->subido_por ? substr($m->subido_por, 0, 120) : null, 'subido_en' => $this->fecha($m->subido_en),
                'total_bolsas' => (int) $m->total_bolsas, 'total_paquetes' => (int) $m->total_packages, 'total_kg' => $m->total_kg ?? 0,
                'coincide_piezas' => (int) (bool) $m->piezas_match, 'estado_id' => $this->ctx->estado('manifiesto', 'vigente'), 'origen_id' => $m->id_origen,
                'created_at' => $this->fecha($m->subido_en) ?? now(), 'updated_at' => now(),
            ]);
            $this->ctx->contar('aereo_manifiestos', 'creadas');
            $this->bolsas($m->id, $id);
        }
    }

    /** Copia las bolsas (codigo, paquetes, kg) del manifiesto de la replica al propio. */
    private function bolsas(int $replicaId, int $manifiestoId): void
    {
        $vigente = $this->ctx->estado('manifiesto_bolsa', 'vigente');
        $vistos = [];
        $filas = [];
        foreach (DB::table('aereo_manifiestos_firebase_bolsas')->where('padre_id', $replicaId)->orderBy('id')->get() as $b) {
            $codigo = strtoupper(trim((string) $b->bolsa_id));
            if ($codigo === '' || isset($vistos[$codigo])) {
                $this->ctx->pendiente('manifiesto_bolsa', (string) $replicaId, 'bolsa_repetida', "Codigo {$codigo} vacio o repetido en el manifiesto.");
                continue;
            }
            $vistos[$codigo] = true;
            $filas[] = ['manifiesto_id' => $manifiestoId, 'codigo' => $codigo, 'paquetes' => (int) $b->paquetes, 'kg' => $b->kg ?? 0, 'estado_id' => $vigente, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('aereo_manifiesto_bolsas', $filas, 500);
    }

    /** Crea los splits que faltan, enlazados a su manifiesto ya conciliado. */
    private function splits(): void
    {
        $existentes = $this->ctx->mapaDe('aereo_splits');
        $manifiestos = DB::table('aereo_manifiestos')->whereNotNull('origen_id')->get(['id', 'guia_id', 'origen_id'])->keyBy('id');
        $origenDeReplica = DB::table('aereo_manifiestos_firebase')->pluck('id_origen', 'id')->all();
        $filas = [];
        foreach (DB::table('aereo_splits_firebase')->orderBy('id')->get() as $s) {
            if (isset($existentes[$s->id_origen])) {
                $this->ctx->contar('aereo_splits', 'ya_existian');
                continue;
            }
            $m = $manifiestos->firstWhere('origen_id', $origenDeReplica[$s->manifiesto_id] ?? null);
            if (! $m) {
                $this->ctx->pendiente('split', $s->id_origen, 'split_sin_manifiesto', "AWB {$s->awb_numero}: su manifiesto no se concilio; solo queda en la replica.");
                continue;
            }
            $cerrado = $s->estado === 'closed';
            $filas[] = [
                'guia_id' => $m->guia_id, 'manifiesto_id' => $m->id, 'esperadas' => (int) $s->expected_bolsas, 'agente' => $s->agente_correo ? substr($s->agente_correo, 0, 120) : null,
                'iniciado_en' => $this->fecha($s->started_en), 'cerrado_en' => $this->fecha($s->cerrado_en), 'reabierto_en' => $this->fecha($s->reopened_en),
                'notas' => $s->limpieza_pruebas ?: null, 'estado_id' => $this->ctx->estado('split', $cerrado ? 'cerrado' : 'abierto'), 'origen_id' => $s->id_origen,
                'created_at' => $this->fecha($s->started_en) ?? now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('aereo_splits', $filas, 200);
    }

    /** Crea las lecturas en orden cronologico; un `removed` anula la lectura ok anterior de esa bolsa. */
    private function escaneos(): void
    {
        $existentes = $this->ctx->mapaDe('aereo_split_escaneos');
        $splits = $this->ctx->mapaDe('aereo_splits');
        $splitDeReplica = DB::table('aereo_splits_firebase')->pluck('id_origen', 'id')->all();
        $vigente = $this->ctx->estado('escaneo', 'vigente');
        $anulado = $this->ctx->estado('escaneo', 'anulado');
        $okVigente = [];     // "split|codigo" => indice en $filas de la lectura ok aun no retirada
        $filas = [];
        foreach (DB::table('aereo_split_escaneos_firebase')->orderBy('en')->orderBy('id')->get() as $e) {
            if (isset($existentes[$e->id_origen])) {
                $this->ctx->contar('aereo_split_escaneos', 'ya_existian');
                continue;
            }
            $splitId = $splits[$splitDeReplica[$e->split_id] ?? ''] ?? null;
            if ($splitId === null) {
                $this->ctx->pendiente('split_escaneo', $e->id_origen, 'escaneo_sin_split', "Lectura {$e->bolsa_id}: su split no se concilio.");
                continue;
            }
            $codigo = strtoupper(trim((string) ($e->bolsa_id ?: $e->raw)));
            $resultado = self::RESULTADOS[$e->resultado] ?? 'no_encontrado';
            $clave = "{$splitId}|{$codigo}";
            if ($resultado === 'retirado' && isset($okVigente[$clave])) {
                $filas[$okVigente[$clave]]['estado_id'] = $anulado;
                $filas[$okVigente[$clave]]['motivo'] = 'Retirada en la referencia';
                unset($okVigente[$clave]);
            }
            if ($resultado === 'ok') {
                $okVigente[$clave] = count($filas);
            }
            $filas[] = [
                'split_id' => $splitId, 'codigo' => substr($codigo, 0, 80), 'resultado' => $resultado, 'fuente' => $e->fuente === 'manual' ? 'manual' : 'camara',
                'leido_en' => $this->fecha($e->en) ?? now(), 'agente' => $e->agente_correo ? substr($e->agente_correo, 0, 120) : null,
                'motivo' => $resultado === 'retirado' ? 'Retiro registrado en la referencia' : null, 'estado_id' => $vigente, 'origen_id' => $e->id_origen,
                'created_at' => $this->fecha($e->en) ?? now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('aereo_split_escaneos', $filas, 500);
    }
}
