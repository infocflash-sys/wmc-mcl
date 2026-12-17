{{-- Transporte: facturas de proveedores de transporte, con filtros, alta con lineas y total vigente. --}}
@extends('layouts.app')
@php $carga = auth()->user()->tienePermiso('transporte.facturas.cargar'); @endphp
@section('titulo', 'Facturas de proveedores de transporte')

@section('contenido')
    <div class="cabecera"><div><h1>Facturas de proveedores de transporte</h1><div class="sub">Total vigente (sin anuladas): USD {{ number_format((float) $vigente, 2, ',', '.') }}. Queda "a revisar" si la suma de líneas no coincide o el número se repite.</div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if($carga)
        <form method="POST" action="{{ route('transporte.facturas.store') }}" class="tarjeta">@csrf<h2>Cargar factura</h2>
            <div class="fila"><div><label>Número</label><input name="numero" required maxlength="40"></div>
                <div><label>Proveedor</label><select name="proveedor_id" required>@foreach($proveedores as $p)<option value="{{ $p->id }}">{{ $p->nombre }}</option>@endforeach</select></div>
                <div><label>Tipo</label><select name="tipo_doc"><option value="factura">Factura</option><option value="nota_credito">Nota de crédito</option></select></div>
                <div><label>Fecha</label><input type="date" name="fecha" required></div><div><label>Vence</label><input type="date" name="vence"></div><div><label>Total USD</label><input type="number" step="0.01" name="total" required></div></div>
            <label>Líneas (una por renglón: tipo; descripción; cantidad; tarifa; monto)</label><textarea name="lineas" rows="4" required placeholder="BUP; Entrega 10/10; 2; 35; 70"></textarea>
            <div><button class="boton">Cargar</button></div></form>
    @endif
    <form method="GET" class="tarjeta fila"><div><label>Proveedor</label><select name="proveedor_id"><option value="">Todos</option>@foreach($proveedores as $p)<option value="{{ $p->id }}" @selected(request('proveedor_id') == $p->id)>{{ $p->nombre }}</option>@endforeach</select></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach(['a_revisar', 'sin_dudas', 'confirmada', 'anulada'] as $e)<option @selected(request('estado') === $e)>{{ $e }}</option>@endforeach</select></div><div><button class="boton">Filtrar</button></div></form>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>Número</th><th>Proveedor</th><th>Tipo</th><th>Fecha</th><th>Vence</th><th>Total USD</th><th>Estado</th></tr></thead><tbody>
        @forelse($facturas as $f)
            <tr class="{{ $f->estaEn('anulada') ? 'anulado' : '' }}"><td><a href="{{ route('transporte.facturas.show', $f->id) }}">{{ $f->numero ?? 's/n' }}</a></td><td>{{ $f->proveedor?->nombre ?? '—' }}</td><td>{{ $f->tipo_doc }}</td><td>{{ $f->fecha?->format('d/m/Y') }}</td><td>{{ $f->vence?->format('d/m/Y') }}</td><td>{{ number_format((float) $f->total, 2, ',', '.') }}</td><td>{{ $f->estado->nombre }}</td></tr>
        @empty<tr><td colspan="7">No hay facturas.</td></tr>@endforelse
    </tbody></table>{{ $facturas->links() }}</div>
@endsection
