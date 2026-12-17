{{-- Almacen: tarifario de almacen y de servicios de bodega, con precios de lista y precios propios de cada cliente. --}}
@extends('layouts.app')
@php $gestiona = auth()->user()->tienePermiso('almacen.tarifas.gestionar'); @endphp
@section('titulo', 'Tarifario de almacén')

@section('contenido')
    <div class="cabecera"><div><h1>Tarifario de almacén y bodega</h1><div class="sub">Precios de lista y precios propios por cliente (tienen prioridad). Cambiar un precio no modifica los cargos ya generados.</div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif

    <div class="tarjeta tabla-wrap"><h2>Almacén (por contenedor / WR)</h2>
        <table><thead><tr><th>Concepto</th><th>Evento</th><th>Unidad</th><th>Tipo</th><th>USD</th><th>Estado</th>@if($gestiona)<th></th>@endif</tr></thead><tbody>
        @foreach($almacen as $t)
            <tr class="{{ $t->estaEn('inactiva') ? 'anulado' : '' }}"><td>{{ $t->nombre }}</td><td>{{ $t->evento }}</td><td>{{ $t->unidad }}</td><td>{{ $t->cargo_tipo }}</td><td>{{ (float) $t->precio }}</td><td>{{ $t->estado->nombre }}</td>
                @if($gestiona)<td><form method="POST" action="{{ route('almacen.tarifas.precio', ['almacen', $t->id]) }}" class="fila">@csrf<input type="number" step="0.0001" name="precio" value="{{ (float) $t->precio }}" size="6" required><button class="boton secundario">Guardar</button></form></td>@endif</tr>
        @endforeach
        </tbody></table></div>

    <div class="tarjeta tabla-wrap"><h2>Precios propios por cliente (almacén)</h2>
        <table><thead><tr><th>Cliente</th><th>Concepto</th><th>USD</th><th>Estado</th></tr></thead><tbody>
        @forelse($almacenCliente as $x)<tr><td>{{ $x->cliente->nombre }}</td><td>{{ $x->tarifa->nombre }}</td><td>{{ (float) $x->precio }}</td><td>{{ $x->estado->nombre }}</td></tr>@empty<tr><td colspan="4">Sin precios propios.</td></tr>@endforelse
        </tbody></table>
        @if($gestiona)
            <form method="POST" action="{{ route('almacen.tarifas.excepcion', 'almacen') }}" class="fila">@csrf
                <div><label>Cliente</label><select name="cliente_id">@foreach($clientes as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach</select></div>
                <div><label>Concepto</label><select name="tarifa_id">@foreach($almacen as $t)<option value="{{ $t->id }}">{{ $t->nombre }}</option>@endforeach</select></div>
                <div><label>USD</label><input type="number" step="0.0001" name="precio" required></div><div><button class="boton">Guardar precio del cliente</button></div></form>
        @endif
    </div>

    <div class="tarjeta tabla-wrap"><h2>Servicios de bodega</h2>
        <table><thead><tr><th>Concepto</th><th>Servicio</th><th>Modo</th><th>Unidad</th><th>USD</th><th>Mínimo</th><th>Días libres</th><th>Estado</th>@if($gestiona)<th></th>@endif</tr></thead><tbody>
        @foreach($servicios as $t)
            <tr class="{{ $t->estaEn('inactiva') ? 'anulado' : '' }}"><td>{{ $t->nombre }}</td><td>{{ $t->servicio_tipo }}</td><td>{{ $t->modo_carga }}</td><td>{{ $t->unidad }}</td><td>{{ (float) $t->precio }}</td><td>{{ $t->minimo_cargo !== null ? (float) $t->minimo_cargo : '—' }}</td><td>{{ $t->free_dias ?? '—' }}</td><td>{{ $t->estado->nombre }}</td>
                @if($gestiona)<td><form method="POST" action="{{ route('almacen.tarifas.precio', ['bodega', $t->id]) }}" class="fila">@csrf<input type="number" step="0.0001" name="precio" value="{{ (float) $t->precio }}" size="6" required><input type="number" step="0.01" name="minimo_cargo" value="{{ $t->minimo_cargo }}" size="5" placeholder="mín."><button class="boton secundario">Guardar</button></form></td>@endif</tr>
        @endforeach
        </tbody></table>
        <p class="sub">Días libres, ciclo y recargo por parada extra se guardan como en la referencia pero todavía no se calculan solos (no se pudo confirmar su regla).</p></div>

    <div class="tarjeta tabla-wrap"><h2>Excepciones por cliente (bodega)</h2>
        <table><thead><tr><th>Cliente</th><th>Concepto</th><th>USD</th><th>Mínimo</th><th>Estado</th></tr></thead><tbody>
        @forelse($serviciosCliente as $x)<tr><td>{{ $x->cliente->nombre }}</td><td>{{ $servicios->firstWhere('id', $x->tarifa_id)?->nombre }}</td><td>{{ (float) $x->precio }}</td><td>{{ $x->minimo_cargo !== null ? (float) $x->minimo_cargo : '—' }}</td><td>{{ $x->estado->nombre }}</td></tr>@empty<tr><td colspan="5">Sin excepciones.</td></tr>@endforelse
        </tbody></table>
        @if($gestiona)
            <form method="POST" action="{{ route('almacen.tarifas.excepcion', 'bodega') }}" class="fila">@csrf
                <div><label>Cliente</label><select name="cliente_id">@foreach($clientes as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach</select></div>
                <div><label>Concepto</label><select name="tarifa_id">@foreach($servicios as $t)<option value="{{ $t->id }}">{{ $t->nombre }}</option>@endforeach</select></div>
                <div><label>USD</label><input type="number" step="0.0001" name="precio" required></div><div><label>Mínimo</label><input type="number" step="0.01" name="minimo_cargo"></div><div><button class="boton">Guardar excepción</button></div></form>
        @endif
    </div>
@endsection
