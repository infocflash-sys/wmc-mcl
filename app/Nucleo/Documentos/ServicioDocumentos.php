<?php

namespace App\Nucleo\Documentos;

use App\Nucleo\Estados\Estado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Sube documentos con versiones: guarda el archivo en el disco privado y deja la version anterior como "reemplazado". */
class ServicioDocumentos
{
    /** Disco donde viven los archivos (privado: se descargan solo por la ruta autenticada). */
    public const DISCO = 'local';

    /**
     * Sube `$archivo` como la proxima version del documento `$tipo` del elemento `$dueno`.
     * Todo o nada: si falla el guardado en la base, el archivo recien escrito se quita del disco.
     */
    public static function subir(Model $dueno, string $tipo, UploadedFile $archivo): Documento
    {
        $alias = $dueno->getMorphClass();
        $hash = hash_file('sha256', $archivo->getRealPath());
        $extension = strtolower($archivo->getClientOriginalExtension() ?: 'bin');

        return DB::transaction(function () use ($dueno, $alias, $tipo, $archivo, $hash, $extension) {
            // Se bloquean las versiones existentes para que dos subidas simultaneas no repitan numero de version.
            $anteriores = Documento::where('documentable_type', $alias)->where('documentable_id', $dueno->getKey())->where('tipo', $tipo)->lockForUpdate()->get();
            $version = ($anteriores->max('version') ?? 0) + 1;
            $ruta = $archivo->storeAs("documentos/{$alias}/{$dueno->getKey()}/{$tipo}", "v{$version}_" . substr($hash, 0, 10) . ".{$extension}", self::DISCO);

            try {
                foreach ($anteriores->filter(fn ($d) => $d->estaEn('vigente')) as $vieja) {
                    $vieja->cambiarEstado('reemplazado', "Reemplazado por la version {$version}");
                }
                $nuevo = new Documento([
                    'documentable_type' => $alias, 'documentable_id' => $dueno->getKey(), 'tipo' => $tipo, 'version' => $version,
                    'nombre_original' => mb_substr($archivo->getClientOriginalName(), 0, 190), 'ruta' => $ruta,
                    'mime' => $archivo->getClientMimeType(), 'tamano_bytes' => $archivo->getSize(), 'hash_sha256' => $hash,
                ]);
                $nuevo->estado_id = Estado::idDe('documento', 'vigente');
                $nuevo->save();
            } catch (\Throwable $e) {
                Storage::disk(self::DISCO)->delete($ruta);
                throw $e;
            }

            return $nuevo;
        });
    }
}
