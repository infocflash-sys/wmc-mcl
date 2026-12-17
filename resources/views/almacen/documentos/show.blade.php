{{-- Ficha de un checklist documental: controles por tipo, archivos adjuntos, comentarios y archivado. --}}
@extends('layouts.app')
@php $opera = auth()->user()->tienePermiso('almacen.documentos.operar'); $archiva = auth()->user()->tienePermiso('almacen.documentos.archivar'); $activo = $d->estaEn('activo'); @endphp
@section('titulo', 'Checklist ' . ($d->wr_numero ?: $d->po_numero))

@section('contenido')
    <div class="cabecera"><div><h1>Checklist {{ $d->wr_numero ?: '(sin WR)' }} · PO {{ $d->po_numero ?: '—' }}</h1><div class="sub">{{ $d->cliente->nombre }} · {{ $d->proveedor ?: 'sin proveedor' }} · {{ $d->estado->nombre }}{{ $d->motivo_archivo ? ' (' . $d->motivo_archivo . ')' : '' }}</div></div></div>
    <div class="tarjeta tabla-wrap">
        <h2>Documentos</h2>
        <table><thead><tr><th>Documento</th><th>Estado</th>@if($opera && $activo)<th>Cambiar a</th>@endif</tr></thead><tbody>
            @foreach($controles as $c)<tr><td>{{ $c->tipo->nombre }}</td><td>{{ $c->estado->nombre }}</td>
                @if($opera && $activo)<td>@foreach(['pendiente' => 'Pendiente', 'presente' => 'Presente', 'no_aplica' => 'No aplica'] as $k => $n)@if(! $c->estaEn($k))<form method="POST" action="{{ route('almacen.documentos.marcar', [$d->id, $c->id]) }}" style="display:inline">@csrf<input type="hidden" name="resultado" value="{{ $k }}"><button class="boton secundario">{{ $n }}</button></form> @endif @endforeach</td>@endif</tr>@endforeach
        </tbody></table>
    </div>
    <div class="tarjeta tabla-wrap">
        <h2>Archivos ({{ $d->archivos->count() }})</h2>
        <table><tbody>@forelse($d->archivos as $a)<tr><td>{{ $a->nombre }}</td><td>{{ $a->subido_por }}</td><td>{{ $a->subido_en?->format('d/m/Y H:i') }}</td>
            @if($archiva)<td><form method="POST" action="{{ route('almacen.documentos.quitar', [$d->id, 'archivo', $a->id]) }}" class="fila">@csrf<input name="motivo" placeholder="Motivo" required minlength="5"><button class="boton secundario">Quitar</button></form></td>@endif</tr>@empty<tr><td>Sin archivos.</td></tr>@endforelse</tbody></table>
        @if($opera && $activo)<form method="POST" action="{{ route('almacen.documentos.adjuntar', $d->id) }}" enctype="multipart/form-data" class="fila">@csrf<input type="file" name="archivo" required><button class="boton">Adjuntar</button></form>@endif
    </div>
    <div class="tarjeta">
        <h2>Comentarios ({{ $d->comentarios->count() }})</h2>
        @foreach($d->comentarios as $c)<div><b>{{ $c->autor }}</b> · {{ $c->comentado_en?->format('d/m/Y H:i') }} — {{ $c->texto }}
            @if($archiva)<form method="POST" action="{{ route('almacen.documentos.quitar', [$d->id, 'comentario', $c->id]) }}" class="fila" style="display:inline-flex">@csrf<input name="motivo" placeholder="Motivo" required minlength="5"><button class="boton secundario">Quitar</button></form>@endif</div>@endforeach
        @if($opera && $activo)<form method="POST" action="{{ route('almacen.documentos.comentar', $d->id) }}" class="fila">@csrf<input name="texto" required maxlength="1000" placeholder="Comentario"><button class="boton">Agregar</button></form>@endif
    </div>
    @if($archiva && $activo)<form method="POST" action="{{ route('almacen.documentos.archivar', $d->id) }}" class="tarjeta fila">@csrf<div><label>Motivo para archivar</label><input name="motivo" required minlength="5"></div><div><button class="boton secundario">Archivar checklist</button></div></form>@endif
@endsection
