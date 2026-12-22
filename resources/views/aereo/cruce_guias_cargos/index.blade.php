{{-- Carga aerea: cruce de guias despachadas contra sus cargos (sin cargo, vuelo distinto, cargo sin factura, facturada). Solo lectura. --}}
@extends('layouts.app')
@section('titulo', 'Cruce de guías y cargos')

@section('contenido')
    <div class="cabecera"><div><h1>Cruce de guías y cargos</h1><div class="sub">Guías despachadas de clientes reales contra los cargos que tienen. Es un reporte: no corrige nada.</div></div></div>
    <form method="get" class="tarjeta fila">
        <label>Desde (salida del vuelo) <input type="date" name="desde" value="{{ request('desde') }}"></label>
        <label><input type="checkbox" name="todas" value="1" @checked(request('todas'))> Mostrar también las que están bien</label>
        <button class="boton">Filtrar</button>
    </form>
    <div class="tarjeta tabla-wrap"><h2>Resumen por cliente ({{ $total }} guías)</h2><table><thead><tr><th>Cliente</th><th>Guías</th>@foreach($categorias as $rotulo)<th>{{ $rotulo }}</th>@endforeach</tr></thead><tbody>
        @forelse($resumen as $cliente => $f)<tr><td>{{ $cliente }}</td><td>{{ $f['total'] }}</td>@foreach($categorias as $c => $rotulo)<td>{{ $f[$c] }}</td>@endforeach</tr>
        @empty<tr><td colspan="6">No hay guías despachadas para el filtro elegido.</td></tr>@endforelse
    </tbody></table></div>
    <div class="tarjeta tabla-wrap"><h2>Detalle ({{ $detalle->count() }}, máximo 300)</h2><table><thead><tr><th>Cliente</th><th>AWB</th><th>Vuelo</th><th>Cargos</th><th>Monto USD</th><th>Situación</th></tr></thead><tbody>
        @forelse($detalle as $g)<tr><td>{{ $g->cliente }}</td><td><a href="{{ route('aereo.guias.show', $g->id) }}">{{ $g->awb_normalizado }}</a></td><td>{{ $g->numero_vuelo }}</td><td>{{ $g->cargos }}</td><td>{{ number_format($g->monto, 2, ',', '.') }}</td><td>{{ $categorias[$g->categoria] }}</td></tr>
        @empty<tr><td colspan="6">Ninguna guía con problema.</td></tr>@endforelse
    </tbody></table></div>
@endsection
