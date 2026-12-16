<?php

namespace App\Console\Conciliacion;

use App\Modulos\Maestros\Modelos\EmpresaTransporte;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE EMPRESAS DE TRANSPORTE: arma el maestro `empresas_transporte` (sin duplicar variantes del mismo nombre) y enlaza
 * recepciones y ordenes de retiro. Fuentes: (1) el nombre de la empresa de cada recepcion, extraido del cache local a
 * `storage/app/conciliacion/empresas_recepcion.json` (id de la recepcion => empresa; NUNCA trae chofer, documento ni patente) y
 * (2) el texto `empresa_transporte` de cada orden de retiro. Se crea la empresa con la variante MAS FRECUENTE como nombre visible.
 */
class ConciliaEmpresasTransporte
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Lee el archivo de empresas por recepcion (vacio si no esta). */
    private function archivo(): array
    {
        $ruta = storage_path('app/conciliacion/empresas_recepcion.json');

        return is_file($ruta) ? (json_decode((string) file_get_contents($ruta), true) ?: []) : [];
    }

    /** Crea el maestro con la variante mas usada de cada nombre y enlaza recepciones y retiros que aun no tienen empresa. */
    public function ejecutar(): void
    {
        $porRecepcion = $this->archivo();
        $variantes = [];
        foreach ($porRecepcion as $nombre) {
            $variantes[EmpresaTransporte::normalizar($nombre)][trim($nombre)] = ($variantes[EmpresaTransporte::normalizar($nombre)][trim($nombre)] ?? 0) + 1;
        }
        foreach (DB::table('aereo_retiros')->whereNotNull('empresa_transporte')->pluck('empresa_transporte') as $nombre) {
            $variantes[EmpresaTransporte::normalizar($nombre)][trim($nombre)] = ($variantes[EmpresaTransporte::normalizar($nombre)][trim($nombre)] ?? 0) + 1;
        }
        unset($variantes['']);
        $ids = [];
        foreach ($variantes as $clave => $nombres) {
            arsort($nombres);
            $empresa = EmpresaTransporte::where('nombre_normalizado', $clave)->first();
            if (! $empresa) {
                $empresa = EmpresaTransporte::buscarOCrear((string) array_key_first($nombres));
                $this->ctx->contar('empresas_transporte', 'creadas');
            }
            $ids[$clave] = $empresa->id;
        }
        $this->enlazarRecepciones($porRecepcion, $ids);
        $this->enlazarRetiros($ids);
    }

    /** Pone la empresa en las recepciones que no la tienen (clave de origen = id de la recepcion en la referencia). */
    private function enlazarRecepciones(array $porRecepcion, array $ids): void
    {
        $recepciones = DB::table('aereo_recepciones')->whereNull('empresa_transporte_id')->whereNotNull('origen_id')->pluck('id', 'origen_id');
        foreach ($recepciones as $origen => $id) {
            $nombre = $porRecepcion[$origen] ?? null;
            if ($nombre !== null && isset($ids[EmpresaTransporte::normalizar($nombre)])) {
                DB::table('aereo_recepciones')->where('id', $id)->update(['empresa_transporte_id' => $ids[EmpresaTransporte::normalizar($nombre)]]);
                $this->ctx->contar('aereo_recepciones', 'con_empresa');
            }
        }
    }

    /** Pone la empresa en las ordenes de retiro segun su texto. */
    private function enlazarRetiros(array $ids): void
    {
        foreach (DB::table('aereo_retiros')->whereNull('empresa_transporte_id')->whereNotNull('empresa_transporte')->get(['id', 'empresa_transporte']) as $r) {
            $clave = EmpresaTransporte::normalizar($r->empresa_transporte);
            if (isset($ids[$clave])) {
                DB::table('aereo_retiros')->where('id', $r->id)->update(['empresa_transporte_id' => $ids[$clave]]);
                $this->ctx->contar('aereo_retiros', 'con_empresa');
            }
        }
    }
}
