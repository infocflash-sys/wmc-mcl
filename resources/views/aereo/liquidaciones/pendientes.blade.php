{{-- Carga aerea: tablero de cargos sin liquidar con su antiguedad y de liquidaciones anuladas que aun no tienen reemplazo. --}}
@extends('layouts.app')
@section('titulo', 'Pendientes de liquidar')

@section('contenido')
    <div class="cabecera"><div><h1>Pendientes de liquidar</h1><div class="sub">Cargos pendientes por cliente y vuelo, con los días desde el despacho.</div></div><a class="boton secundario" href="{{ route('aereo.liquidaciones.index') }}">Liquidaciones</a></div>
    <div class="tarjeta fila">
        @foreach($resumen as $nombre => $r)<div><b>{{ $nombre }}</b><br>{{ $r['vuelos'] }} vuelo(s) · USD {{ number_format((float) $r['monto'], 2, ',', '.') }}</div>@endforeach
    </div>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>Cliente</th><th>Vuelo</th><th>Cargos</th><th>Monto USD</th><th>Desde</th><th>Días</th></tr></thead><tbody>
        @forelse($pendientes as $p)<tr><td>{{ $p->cliente }}</td><td>{{ $p->vuelo }}</td><td>{{ $p->cargos }}</td><td>{{ number_format((float) $p->monto, 2, ',', '.') }}</td><td>{{ \Illuminate\Support\Carbon::parse($p->desde)->format('d/m/Y') }}</td><td>{{ $p->dias }}</td></tr>@empty<tr><td colspan="6">No hay cargos pendientes.</td></tr>@endforelse
    </tbody></table></div>
    <div class="tarjeta tabla-wrap"><h2>Anuladas sin reemplazo ({{ $sinReemplazo->count() }})</h2><table><thead><tr><th>Número</th><th>Cliente</th><th>Vuelo</th><th>Total USD</th><th>Motivo</th></tr></thead><tbody>
        @forelse($sinReemplazo as $l)<tr><td><a href="{{ route('aereo.liquidaciones.show', $l->id) }}">{{ $l->numero }}</a></td><td>{{ $l->cliente->nombre }}</td><td>{{ $l->vuelo_numero }}</td><td>{{ number_format((float) $l->total, 2, ',', '.') }}</td><td>{{ $l->motivo_anulacion }}</td></tr>@empty<tr><td colspan="5">Ninguna.</td></tr>@endforelse
    </tbody></table></div>
@endsection
