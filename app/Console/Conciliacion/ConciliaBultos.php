<?php

namespace App\Console\Conciliacion;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE BULTOS: pasa `aereo_bultos_firebase` (260.011 piezas fisicas) a `aereo_bultos`, colgadas de su recepcion.
 * Se procesa en bloques para no cargar toda la tabla en memoria. Un bulto sin recepcion (2.421 en la referencia) o con numero
 * de pieza repetido dentro de su recepcion no puede entrar a la tabla diseñada: queda solo en la replica y anotado como pendiente.
 */
class ConciliaBultos
{
    /** Tamaño del bloque de lectura y de insercion. */
    private const BLOQUE = 2000;

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Medida valida para la columna decimal (negativa o desmesurada => null: la referencia convertia libras y pulgadas sin traza, defecto #17). */
    private function medida(mixed $valor, float $maximo): ?float
    {
        $n = $valor === null ? null : (float) $valor;

        return $n !== null && $n >= 0 && $n < $maximo ? $n : null;
    }

    /** Fila de `aereo_bultos` para una pieza fisica, o null (con su pendiente) si no se puede enlazar. */
    private function fila(object $b, array $recepciones, array &$vistos): ?array
    {
        $recepcionId = $recepciones[$b->doc_recepcion_id_origen ?? ''] ?? null;
        if ($recepcionId === null) {
            $this->ctx->pendiente('bulto', $b->id_origen, 'bulto_sin_recepcion', "AWB {$b->awb_numero}: la recepcion no existe o no se concilio; solo queda en la replica.");

            return null;
        }
        $pieza = (int) $b->pieza_numero;
        if ($pieza < 1 || isset($vistos[$recepcionId][$pieza])) {
            $this->ctx->pendiente('bulto', $b->id_origen, $pieza < 1 ? 'bulto_sin_numero' : 'numero_de_pieza_repetido', "Recepcion {$recepcionId}, pieza {$b->pieza_numero}.");

            return null;
        }
        $vistos[$recepcionId][$pieza] = true;

        return [
            'recepcion_id' => $recepcionId, 'numero_pieza' => $pieza, 'codigo_barras' => $b->codigo_barras ? substr($b->codigo_barras, 0, 60) : null,
            'peso_kg' => $this->medida($b->peso_kg, 10_000_000), 'largo_cm' => $this->medida($b->largo_cm, 1_000_000),
            'ancho_cm' => $this->medida($b->ancho_cm, 1_000_000), 'alto_cm' => $this->medida($b->alto_cm, 1_000_000),
            'tipo_embalaje' => $b->embalaje_tipo ? substr($b->embalaje_tipo, 0, 40) : null,
            'estado_id' => $this->ctx->estado('bulto', 'recibido'), 'origen_id' => $b->id_origen,
            'created_at' => $b->creado_en ? Carbon::parse($b->creado_en) : now(), 'updated_at' => now(),
        ];
    }

    /** Recorre las piezas fisicas por bloques y crea las que faltan. */
    public function ejecutar(): void
    {
        $recepciones = $this->ctx->mapaDe('aereo_recepciones');
        $existentes = DB::table('aereo_bultos')->whereNotNull('origen_id')->pluck('origen_id')->flip()->all();
        $vistos = [];
        foreach (DB::table('aereo_bultos')->select('recepcion_id', 'numero_pieza')->cursor() as $x) {
            $vistos[$x->recepcion_id][$x->numero_pieza] = true;     // piezas ya cargadas en corridas anteriores
        }
        DB::table('aereo_bultos_firebase')->orderBy('id')->chunkById(self::BLOQUE, function ($bloque) use ($recepciones, $existentes, &$vistos) {
            $filas = [];
            foreach ($bloque as $b) {
                if (isset($existentes[$b->id_origen])) {
                    $this->ctx->contar('aereo_bultos', 'ya_existian');
                } elseif ($fila = $this->fila($b, $recepciones, $vistos)) {
                    $filas[] = $fila;
                }
            }
            if ($filas) {
                $this->ctx->insertar('aereo_bultos', $filas, self::BLOQUE);
            }
        });
    }
}
