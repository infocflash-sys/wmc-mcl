<?php

namespace Tests\Feature;

use App\Modulos\Almacen\Modelos\Documento;
use App\Modulos\Almacen\Modelos\DocumentoArchivo;
use App\Modulos\Almacen\Modelos\DocumentoComentario;
use App\Modulos\Almacen\Modelos\Recibo;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** ALMACEN, checklist documental: alta con siete controles, marcar, adjuntar, comentar, quitar con motivo, archivar y aislamiento por cliente. */
class AlmacenDocumentosTest extends TestCase
{
    public function test_checklist_completo(): void
    {
        Storage::fake('local');
        $admin = $this->crearUsuario('administrador');
        $c = Cliente::create(['codigo' => 'DOCT', 'nombre' => 'Cliente docs', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $r = Recibo::create(['numero' => 'WR-DOC-1', 'cliente_id' => $c->id, 'tipo_carga' => 'LOC', 'po_numero' => 'PO-77', 'estado_id' => Estado::idDe('alm_recibo', 'recibido')]);

        $this->actingAs($admin)->post(route('almacen.documentos.store'), ['recibo_id' => $r->id])->assertSessionHas('ok');
        $d = Documento::latest('id')->firstOrFail();
        $this->assertSame('WR-DOC-1', $d->wr_numero);
        $this->assertSame(7, $d->controles()->count());
        $control = $d->controles()->first();
        $this->actingAs($admin)->post(route('almacen.documentos.marcar', [$d->id, $control->id]), ['resultado' => 'presente'])->assertSessionHas('ok');
        $this->assertTrue($control->fresh()->estaEn('presente'));
        $this->actingAs($admin)->post(route('almacen.documentos.marcar', [$d->id, $control->id]), ['resultado' => 'otro'])->assertSessionHasErrors('resultado');

        $this->actingAs($admin)->post(route('almacen.documentos.adjuntar', $d->id), ['archivo' => UploadedFile::fake()->create('factura.pdf', 20, 'application/pdf')])->assertSessionHas('ok');
        $this->actingAs($admin)->post(route('almacen.documentos.comentar', $d->id), ['texto' => 'Falta el certificado'])->assertSessionHas('ok');
        $this->actingAs($admin)->get(route('almacen.documentos.show', $d->id))->assertOk()->assertSee('factura.pdf')->assertSee('Falta el certificado');
        $this->actingAs($admin)->get(route('almacen.documentos.index', ['q' => 'PO-77']))->assertOk()->assertSee('WR-DOC-1');

        $a = DocumentoArchivo::firstOrFail();
        $this->actingAs($admin)->post(route('almacen.documentos.quitar', [$d->id, 'archivo', $a->id]), [])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('almacen.documentos.quitar', [$d->id, 'archivo', $a->id]), ['motivo' => 'Subido por error'])->assertSessionHas('ok');
        $this->assertTrue($a->fresh()->estaEn('quitado'));
        $m = DocumentoComentario::firstOrFail();
        $this->actingAs($admin)->post(route('almacen.documentos.quitar', [$d->id, 'comentario', $m->id]), ['motivo' => 'Ya resuelto'])->assertSessionHas('ok');

        $this->actingAs($admin)->post(route('almacen.documentos.archivar', $d->id), ['motivo' => 'Duplicado'])->assertRedirect();
        $this->assertTrue($d->fresh()->estaEn('archivado'));
        $this->actingAs($this->crearUsuario('gerente'))->post(route('almacen.documentos.store'), [])->assertForbidden();
    }

    public function test_un_cliente_externo_solo_ve_sus_checklists(): void
    {
        $a = Cliente::create(['codigo' => 'DOCA', 'nombre' => 'Cliente A', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $b = Cliente::create(['codigo' => 'DOCB', 'nombre' => 'Cliente B', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $estado = Estado::idDe('alm_documento', 'activo');
        $da = Documento::create(['cliente_id' => $a->id, 'po_numero' => 'A', 'estado_id' => $estado]);
        $db = Documento::create(['cliente_id' => $b->id, 'po_numero' => 'B', 'estado_id' => $estado]);
        $u = \App\Modulos\Administracion\Modelos\Usuario::create(['nombre' => 'Externo A', 'email' => 'externodoca@cliente.test', 'clave' => 'clave-de-prueba-1', 'cliente_id' => $a->id, 'estado_id' => Estado::idDe('usuario', 'activo')]);
        $u->asignarRol(\App\Modulos\Administracion\Modelos\Rol::where('codigo', 'cliente')->firstOrFail());
        $this->actingAs($u);
        $this->assertSame([$da->id], Documento::pluck('id')->all());
        $this->assertNull(Documento::find($db->id));
    }
}
