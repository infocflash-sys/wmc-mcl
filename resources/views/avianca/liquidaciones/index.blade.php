{{-- Avianca / Tampa: lista de liquidaciones de handling y generacion del borrador de un periodo. --}}
@extends('layouts.app')
@php $genera = auth()->user()->tienePermiso('avianca.liquidaciones.generar'); @endphp
@section('titulo', 'Liquidaciones de handling')

@section('contenido')
    <div class="cabecera"><div><h1>Liquidaciones de handling</h1><div class="sub">Lo que se cobra a la aerolínea por kilo manejado en cada período. La factura legal se hará con la conexión fiscal: esta liquidación es su insumo.</div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if($genera)
        <form method="POST" action="{{ route('avianca.liquidaciones.generar') }}" class="tarjeta">@csrf<h2>Generar borrador del período</h2>
            <div class="fila"><div><label>Cliente</label><select name="cliente_id" required>@foreach($clientes as $c)<option value="{{ $c->id }}" @selected($c->nombre === 'TAMPA CARGO SAS')>{{ $c->nombre }}</option>@endforeach</select></div>
                <div><label>Desde</label><input type="date" name="inicio" value="{{ old('inicio') }}" required></div><div><label>Hasta</label><input type="date" name="fin" value="{{ old('fin') }}" required></div>
                <div><button class="boton">Generar</button></div></div>
            <div class="sub">Toma los vuelos despachados del período que no estén en otra liquidación vigente; kilos por guía = pallets (o bruto) × tarifa vigente.</div></form>
    @endif
    <form method="GET" class="tarjeta fila"><div><label>Número</label><input name="q" value="{{ request('q') }}" size="10"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach(['borrador', 'revisada', 'emitida', 'anulada'] as $e)<option @selected(request('estado') === $e)>{{ $e }}</option>@endforeach</select></div>
        <div><label>Origen</label><select name="origen"><option value="">Todos</option>@foreach(['calculada' => 'Calculada', 'externa' => 'Factura real cargada', 'excel' => 'Excel de Tampa'] as $k => $v)<option value="{{ $k }}" @selected(request('origen') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><button class="boton">Filtrar</button></div></form>
    <div class="tarjeta tabla-wrap">
        <table><thead><tr><th>Número</th><th>Período</th><th>Origen</th><th>Kilos</th><th>USD/kg</th><th>Total USD</th><th>Vence</th><th>Estado</th></tr></thead><tbody>
        @forelse($liquidaciones as $l)
            <tr class="{{ $l->estaEn('anulada') ? 'anulado' : '' }}"><td><a href="{{ route('avianca.liquidaciones.show', $l->id) }}">{{ $l->numero }}</a></td><td>{{ $l->periodo_etiqueta }}</td><td>{{ $l->origen_tipo }}</td>
                <td>{{ number_format((float) $l->kg_total, 0, ',', '.') }}</td><td>{{ $l->tarifa_kg !== null ? (float) $l->tarifa_kg : '—' }}</td><td>{{ number_format((float) $l->total, 2, ',', '.') }}</td><td>{{ $l->vence_el?->format('d/m/Y') }}</td><td>{{ $l->estado->nombre }}</td></tr>
        @empty
            <tr><td colspan="8">No hay liquidaciones.</td></tr>
        @endforelse
        </tbody></table>
        {{ $liquidaciones->links() }}
        <p class="sub">Total emitido con los filtros aplicados: USD {{ number_format((float) $total, 2, ',', '.') }}</p>
    </div>
@endsection
