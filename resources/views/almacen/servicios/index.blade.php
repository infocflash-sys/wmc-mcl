{{-- Servicios de bodega: lista de ordenes de servicio (SO) y alta. --}}
@extends('layouts.app')
@php $crea = auth()->user()->tienePermiso('almacen.servicios.crear'); @endphp
@section('titulo', 'Servicios de bodega')

@section('contenido')
    <div class="cabecera"><div><h1>Servicios de bodega</h1><div class="sub">Órdenes de servicio sobre la carga del cliente: ingreso y egreso, screening, inspección, almacenaje, transporte.</div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    <form method="GET" class="tarjeta fila"><div><label>Orden, AWB o cliente</label><input name="q" value="{{ request('q') }}"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach(['solicitada', 'ingresada', 'recibida', 'en_proceso', 'completada', 'facturada', 'anulada'] as $e)<option @selected(request('estado') === $e)>{{ $e }}</option>@endforeach</select></div><div><button class="boton">Filtrar</button></div></form>
    @if($crea)
        <form method="POST" action="{{ route('almacen.servicios.store') }}" class="tarjeta">
            @csrf<h2>Nueva orden de servicio</h2>
            <div class="fila">
                <div><label>Cliente</label><select name="cliente_id" required>@foreach($clientes as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach</select></div>
                <div><label>AWB</label><input name="awb_numero" maxlength="40"></div><div><label>Referencia</label><input name="referencia" maxlength="60"></div>
                <div><label>Piezas</label><input type="number" name="piezas_declaradas" min="0" size="5"></div><div><label>Peso (kg)</label><input type="number" step="0.001" name="peso_declarado_kg" min="0"></div>
                <div><label>Tipo de carga</label><select name="tipo_carga">@foreach(\App\Modulos\Almacen\Modelos\ServicioOrden::TIPOS_CARGA as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div><label>Modo</label><select name="modo_carga"><option value="LOC">Local</option><option value="BOND">Bajo aduana</option></select></div>
                <div><label><input type="checkbox" name="solo_transporte" value="1"> Solo transporte</label></div>
            </div>
            <label>Descripción de la carga</label><input name="descripcion_carga" maxlength="160">
            <label>Notas</label><input name="notas" maxlength="255">
            <button class="boton">Crear orden</button>
        </form>
    @endif
    <div class="tarjeta tabla-wrap">
        <table><thead><tr><th>Orden</th><th>Cliente</th><th>AWB</th><th>Modo</th><th>Tipo</th><th>Servicios</th><th>Ingresada</th><th>Estado</th></tr></thead><tbody>
        @forelse($ordenes as $o)
            <tr class="{{ $o->estaEn('anulada') ? 'anulado' : '' }}"><td><a href="{{ route('almacen.servicios.show', $o->id) }}">{{ $o->numero }}</a></td><td>{{ $o->cliente->nombre }}</td><td>{{ $o->awb_numero ?: '—' }}</td><td>{{ $o->modo_carga }}</td><td>{{ $o->tipo_carga }}</td><td>{{ $o->items_count }}</td><td>{{ $o->ingresada_en?->format('d/m/Y H:i') ?? '—' }}</td><td>{{ $o->estado->nombre }}</td></tr>
        @empty
            <tr><td colspan="8">No hay órdenes.</td></tr>
        @endforelse
        </tbody></table>
        {{ $ordenes->links() }}
    </div>
@endsection
