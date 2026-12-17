<?php

namespace Database\Seeders;

use App\Modulos\Almacen\Modelos\DocumentoTipo;
use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/** ALMACEN, checklist documental: estados, tipos de documento controlados y permisos. Idempotente. */
class AlmacenDocumentosSeeder extends Seeder
{
    /** Tipos tal como los usa MCL (los nombres de DREB y MC no estan confirmados: se muestra su sigla). */
    private const TIPOS = ['inv' => 'Factura comercial (invoice)', 'pl' => 'Packing list', '7512' => 'Documento 7512', 'co' => 'Certificado de origen', 'dreb' => 'DREB', 'mc' => 'MC', 'sli' => 'SLI (instrucciones del embarcador)'];

    /** Declara estados, tipos y permisos. */
    public function run(): void
    {
        DeclaradorEstados::declarar('alm_documento', ['activo' => 'Activo', 'archivado' => 'Archivado'], [], false, ['archivado']);
        DeclaradorEstados::declarar('alm_documento', ['activo' => 'Activo', 'archivado' => 'Archivado'], [['activo', 'archivado']], true, ['archivado']);
        DeclaradorEstados::declarar('alm_documento_tipo', ['activo' => 'Activo', 'inactivo' => 'Inactivo'], [['activo', 'inactivo'], ['inactivo', 'activo']], true, []);
        $c = ['pendiente' => 'Pendiente', 'presente' => 'Presente', 'no_aplica' => 'No aplica'];
        DeclaradorEstados::declarar('alm_documento_control', $c, [['pendiente', 'presente'], ['pendiente', 'no_aplica'], ['presente', 'pendiente'], ['presente', 'no_aplica'], ['no_aplica', 'pendiente'], ['no_aplica', 'presente']], false, []);
        foreach (['alm_documento_archivo', 'alm_documento_comentario'] as $e) {
            DeclaradorEstados::declarar($e, ['activo' => 'Activo', 'quitado' => 'Quitado'], [['activo', 'quitado']], true, ['quitado']);
        }
        DeclaradorEstados::declarar('alm_documento_historial', ['registrado' => 'Registrado'], [], false, []);

        $orden = 1;
        foreach (self::TIPOS as $codigo => $nombre) {
            DocumentoTipo::firstOrCreate(['codigo' => $codigo], ['nombre' => $nombre, 'orden' => $orden++, 'estado_id' => Estado::idDe('alm_documento_tipo', 'activo')]);
        }

        RegistradorPermisos::registrar('almacen', 'Almacén', 'activo', [
            'almacen.documentos.ver' => 'Ver los checklists documentales', 'almacen.documentos.operar' => 'Crear checklists, marcar documentos, adjuntar archivos y comentar',
            'almacen.documentos.archivar' => 'Archivar un checklist y quitar archivos o comentarios (con motivo)', 'almacen.documentos.ver_propios' => 'Ver los checklists de su propia empresa (cliente externo)',
        ]);
        RegistradorPermisos::conceder('gerente', ['almacen.documentos.ver']);
        RegistradorPermisos::conceder('operador', ['almacen.documentos.ver', 'almacen.documentos.operar', 'almacen.documentos.archivar']);
    }
}
