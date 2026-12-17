<?php

namespace App\Nucleo\Http;

use App\Http\Controllers\Controller;
use App\Nucleo\Documentos\Documento;
use App\Nucleo\Documentos\ServicioDocumentos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga de documentos con versiones. El archivo vive en un disco privado: solo se entrega a quien puede ver
 * a su dueno (el filtro por cliente del dueno aplica: un cliente no descarga lo de otro). Cada descarga queda en el log.
 */
class DocumentoController extends Controller
{
    /** Entrega una version del documento (cualquier version, vigente o reemplazada). */
    public function descargar(Request $peticion, int $id): StreamedResponse
    {
        $doc = Documento::findOrFail($id);
        // Resolver al dueno aplica sus filtros globales: si no lo puede ver, no existe para este usuario.
        abort_unless($doc->documentable, 404);
        abort_unless($peticion->user()->tienePermiso($this->permisoVer($doc->documentable_type)), 403);
        abort_unless(Storage::disk(ServicioDocumentos::DISCO)->exists($doc->ruta), 404);

        return Storage::disk(ServicioDocumentos::DISCO)->download($doc->ruta, $doc->nombre_original);
    }

    /** Permiso de lectura segun el tipo de dueno (hold hoy; se agregan al sumar duenos nuevos). */
    private function permisoVer(string $tipo): string
    {
        return ['hold' => 'aereo.holds.ver', 'manifiesto' => 'aereo.manifiestos.ver', 'pedido_retiro' => 'aereo.pedidos_retiro.ver', 'screening' => 'aereo.screenings.ver', 'guia' => 'aereo.guias.ver'][$tipo] ?? abort(404);
    }
}
