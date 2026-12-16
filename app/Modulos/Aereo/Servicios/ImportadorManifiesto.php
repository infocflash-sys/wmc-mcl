<?php

namespace App\Modulos\Aereo\Servicios;

use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Manifiesto;
use App\Modulos\Aereo\Modelos\ManifiestoBolsa;
use App\Nucleo\Documentos\ServicioDocumentos;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\CSV\Reader as LectorCsv;
use OpenSpout\Reader\XLSX\Reader as LectorXlsx;

/*
 * IMPORTADOR DE MANIFIESTOS: lee un Excel (.xlsx) o CSV con una fila por bolsa y crea la version siguiente del manifiesto de
 * la guia. Reconoce las columnas por el titulo (bolsa/saco/codigo, paquetes/piezas, kg/peso); si no hay titulo usa las tres
 * primeras columnas en ese orden. Los codigos repetidos dentro del archivo se cuentan aparte y no se duplican. Todo o nada.
 * Supuesto de formato a confirmar con un Excel real de MCL (la referencia no conserva el archivo original aqui).
 */
class ImportadorManifiesto
{
    /** Lee el archivo y devuelve ['bolsas' => [codigo => [paquetes, kg]], 'repetidas' => n]. */
    public function leer(UploadedFile $archivo): array
    {
        $esCsv = in_array(strtolower($archivo->getClientOriginalExtension()), ['csv', 'txt'], true);
        $lector = $esCsv ? new LectorCsv() : new LectorXlsx();
        $lector->open($archivo->getRealPath());
        $bolsas = [];
        $repetidas = 0;
        $columnas = ['codigo' => 0, 'paquetes' => 1, 'kg' => 2];
        $primera = true;
        foreach ($lector->getSheetIterator() as $hoja) {
            foreach ($hoja->getRowIterator() as $fila) {
                $celdas = array_map(fn ($c) => is_string($c) ? trim($c) : $c, $fila->toArray());
                if ($primera && ($titulos = $this->titulos($celdas))) {
                    $columnas = $titulos;
                    $primera = false;
                    continue;
                }
                $primera = false;
                $codigo = strtoupper((string) ($celdas[$columnas['codigo']] ?? ''));
                if ($codigo === '') {
                    continue;
                }
                if (isset($bolsas[$codigo])) {
                    $repetidas++;
                    continue;
                }
                $bolsas[$codigo] = [max(0, (int) ($celdas[$columnas['paquetes']] ?? 0)), max(0, round((float) str_replace(',', '.', (string) ($celdas[$columnas['kg']] ?? 0)), 3))];
            }
            break;                                              // solo la primera hoja
        }
        $lector->close();

        return ['bolsas' => $bolsas, 'repetidas' => $repetidas];
    }

    /** Si la fila es de titulos, devuelve la posicion de cada columna; si no, null. */
    private function titulos(array $celdas): ?array
    {
        $mapa = [];
        foreach ($celdas as $i => $texto) {
            $t = strtolower((string) $texto);
            if (preg_match('/bolsa|saco|bag|codigo|código|code|^id$/', $t)) {
                $mapa['codigo'] ??= $i;
            } elseif (preg_match('/paquete|package|pieza|piece|cant|qty/', $t)) {
                $mapa['paquetes'] ??= $i;
            } elseif (preg_match('/kg|peso|weight/', $t)) {
                $mapa['kg'] ??= $i;
            }
        }

        return isset($mapa['codigo']) ? $mapa + ['paquetes' => 99, 'kg' => 99] : null;
    }

    /** Crea la proxima version del manifiesto de la guia con las bolsas leidas; la vigente anterior pasa a "reemplazado". */
    public function importar(Guia $guia, UploadedFile $archivo, ?string $subidoPor): array
    {
        $datos = $this->leer($archivo);
        if (! $datos['bolsas']) {
            throw new OperacionNoPermitida('El archivo no trae ninguna bolsa: revise que el código esté en la primera columna.');
        }

        return DB::transaction(function () use ($guia, $archivo, $datos, $subidoPor) {
            $anterior = Manifiesto::where('guia_id', $guia->id)->lockForUpdate()->orderByDesc('version')->first();
            $anterior?->estaEn('vigente') && $anterior->cambiarEstado('reemplazado', 'Reemplazado por una versión nueva');
            $manifiesto = new Manifiesto([
                'guia_id' => $guia->id, 'version' => ($anterior->version ?? 0) + 1, 'archivo_nombre' => mb_substr($archivo->getClientOriginalName(), 0, 190),
                'subido_por' => $subidoPor, 'subido_en' => now(), 'total_bolsas' => count($datos['bolsas']),
                'total_paquetes' => array_sum(array_column($datos['bolsas'], 0)), 'total_kg' => array_sum(array_column($datos['bolsas'], 1)),
                'coincide_piezas' => count($datos['bolsas']) === (int) $guia->piezas_declaradas,
            ]);
            $manifiesto->estado_id = Estado::idDe('manifiesto', 'vigente');
            $manifiesto->save();
            $vigente = Estado::idDe('manifiesto_bolsa', 'vigente');
            foreach (array_chunk($datos['bolsas'], 1000, true) as $lote) {
                $filas = [];
                foreach ($lote as $codigo => [$paquetes, $kg]) {
                    $filas[] = ['manifiesto_id' => $manifiesto->id, 'codigo' => $codigo, 'paquetes' => $paquetes, 'kg' => $kg, 'estado_id' => $vigente, 'created_at' => now(), 'updated_at' => now()];
                }
                ManifiestoBolsa::insert($filas);
            }
            ServicioDocumentos::subir($manifiesto, 'manifiesto_excel', $archivo);

            return ['manifiesto' => $manifiesto, 'repetidas' => $datos['repetidas']];
        });
    }
}
