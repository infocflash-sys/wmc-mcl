{{-- Checklist documental de almacen: lista con el avance de documentos presentes y alta de un checklist. --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('almacen.documentos.operar'); @endphp
@section('titulo', 'Checklist documental')

@section('contenido')
    <div class="cabecera"><div><h1>Checklist documental</h1><div class="sub">Control de los documentos de cada PO (factura, packing, 7512, certificado de origen...) con sus archivos y comentarios.</div></div></div>
    <form method="GET" class="tarjeta fila">
        <div><label>WR, PO o proveedor</label><input name="q" value="{{ request('q') }}"></div>
        <div><label>Cliente</label><select name="cliente_id"><option value="">Todos</option>@foreach($clientes as $c)<option value="{{ $c->id }}" @selected(request('cliente_id') == $c->id)>{{ $c->nombre }}</option>@endforeach</select></div>
        <div><label>Estado</label><select name="estado">@foreach(['activo', 'archivado'] as $e)<option @selected(request('estado', 'activo') === $e)>{{ $e }}</option>@endforeach</select></div>
        <div><button class="boton">Filtrar</button></div>
    </form>
    @if($puede)
        <form method="POST" action="{{ route('almacen.documentos.store') }}" class="tarjeta fila">@csrf
            <div><label>Cliente</label><select name="cliente_id" required>@foreach($clientes as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach</select></div>
            <div><label>PO</label><input name="po_numero" maxlength="80"></div>
            <div><label>Proveedor</label><input name="proveedor" maxlength="160"></div>
            <div><button class="boton">Crear checklist</button></div>
        </form>
    @endif
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>WR</th><th>PO</th><th>Cliente</th><th>Proveedor</th><th>Presentes</th><th>Pendientes</th><th>Última modificación</th></tr></thead>
            <tbody>@forelse($documentos as $d)<tr><td><a href="{{ route('almacen.documentos.show', $d->id) }}">{{ $d->wr_numero ?: '—' }}</a></td><td>{{ $d->po_numero }}</td><td>{{ $d->cliente->nombre }}</td><td>{{ $d->proveedor }}</td><td>{{ $d->presentes }}</td><td>{{ $d->pendientes }}</td><td>{{ $d->ultimo_modificado_en?->format('d/m/Y H:i') }}</td></tr>@empty<tr><td colspan="7">No hay checklists.</td></tr>@endforelse</tbody>
        </table>
        {{ $documentos->links() }}
    </div>
@endsection
