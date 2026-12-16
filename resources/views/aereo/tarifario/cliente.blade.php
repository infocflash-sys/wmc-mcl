{{-- Tarifas de un cliente: datos de facturacion, tarifas vigentes, cambio de precio con vigencia e historial. --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('aereo.tarifario.modificar'); $fmt = fn ($n) => number_format($n, 4, ',', '.'); @endphp
@section('titulo', 'Tarifas · ' . $cliente->nombre)

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.tarifario.index') }}">Tarifario</a> / {{ $cliente->nombre }}</div>
    <div class="cabecera"><div><h1>{{ $cliente->nombre }}</h1><div class="sub">{{ $vigentes->count() }} tarifas vigentes · {{ $fact?->condicion_pago_texto ?: 'sin condición de pago' }} · base de peso {{ $fact?->base_peso ?? 'cobrable' }}</div></div></div>

    <div class="tarjeta tabla-wrap">
        <h2>Tarifas vigentes</h2>
        <table>
            <thead><tr><th>Concepto</th><th>Aerolínea</th><th>Tarifa (USD)</th><th>Mínimo</th><th>Se cobra</th><th>Vigente desde</th></tr></thead>
            <tbody>
            @forelse($vigentes as $t)
                <tr class="{{ $t->habilitada ? '' : 'anulado' }}"><td>{{ $t->concepto->nombre }}</td><td>{{ $t->aerolinea?->nombre ?? $t->aerolinea_texto ?? 'Todas' }}</td><td>{{ $fmt($t->tarifa) }}</td><td>{{ $t->cargo_minimo !== null ? number_format($t->cargo_minimo, 2, ',', '.') : '—' }}</td><td>{{ $t->habilitada ? 'Sí' : 'No (deshabilitada)' }}</td><td>{{ $t->vigente_desde->format('d/m/Y') }}</td></tr>
            @empty
                <tr><td colspan="6" class="vacio">Este cliente no tiene tarifas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($puede)
        <form method="POST" class="tarjeta" action="{{ route('aereo.tarifario.cambiar', $cliente->id) }}">
            @csrf<h2>Poner o cambiar un precio</h2>
            <p class="suave">Si ya existe una tarifa para ese concepto y aerolínea, queda reemplazada desde el día anterior a la nueva vigencia.</p>
            <div class="fila">
                <div><label>Concepto *</label><select name="concepto_id" required>@foreach($conceptos as $c)<option value="{{ $c->id }}" @selected(old('concepto_id') == $c->id)>{{ $c->nombre }}</option>@endforeach</select></div>
                <div><label>Aerolínea (opcional)</label><select name="aerolinea_id"><option value="">Todas</option>@foreach($aerolineas as $a)<option value="{{ $a->id }}">{{ $a->nombre }}</option>@endforeach</select></div>
            </div>
            <div class="fila">
                <div>@include('componentes.campo', ['nombre' => 'tarifa', 'etiqueta' => 'Tarifa (USD)', 'tipo' => 'number', 'requerido' => true, 'attrs' => 'min="0" step="0.0001"'])</div>
                <div>@include('componentes.campo', ['nombre' => 'cargo_minimo', 'etiqueta' => 'Cargo mínimo', 'tipo' => 'number', 'attrs' => 'min="0" step="0.01"'])</div>
                <div>@include('componentes.campo', ['nombre' => 'vigente_desde', 'etiqueta' => 'Vigente desde', 'tipo' => 'date', 'valor' => now()->toDateString(), 'requerido' => true])</div>
            </div>
            <label><input type="checkbox" name="habilitada" value="1" checked> Se cobra (si no, queda cargada pero deshabilitada)</label>
            <p style="margin-top:12px"><button class="btn" type="submit">Guardar tarifa</button></p>
        </form>
    @endif

    <div class="tarjeta tabla-wrap">
        <h2>Historial ({{ $historial->count() }})</h2>
        <table>
            <thead><tr><th>Concepto</th><th>Aerolínea</th><th>Tarifa (USD)</th><th>Desde</th><th>Hasta</th></tr></thead>
            <tbody>@forelse($historial as $t)<tr class="anulado"><td>{{ $t->concepto->nombre }}</td><td>{{ $t->aerolinea?->nombre ?? $t->aerolinea_texto ?? 'Todas' }}</td><td>{{ $fmt($t->tarifa) }}</td><td>{{ $t->vigente_desde->format('d/m/Y') }}</td><td>{{ $t->vigente_hasta?->format('d/m/Y') }}</td></tr>@empty<tr><td colspan="5" class="vacio">Todavía no hubo cambios de precio.</td></tr>@endforelse</tbody>
        </table>
    </div>

    @if($puede)
        <form method="POST" class="tarjeta" action="{{ route('aereo.tarifario.facturacion', $cliente->id) }}">
            @csrf<h2>Datos de facturación</h2>
            <div class="fila">
                <div>@include('componentes.campo', ['nombre' => 'razon_social', 'etiqueta' => 'Razón social', 'valor' => $fact?->razon_social, 'attrs' => 'maxlength="160"'])</div>
                <div>@include('componentes.campo', ['nombre' => 'id_fiscal', 'etiqueta' => 'ID fiscal', 'valor' => $fact?->id_fiscal, 'attrs' => 'maxlength="40"'])</div>
                <div>@include('componentes.campo', ['nombre' => 'numero_cuenta', 'etiqueta' => 'N° de cuenta', 'valor' => $fact?->numero_cuenta, 'attrs' => 'maxlength="40"'])</div>
            </div>
            <div class="fila">
                <div>@include('componentes.campo', ['nombre' => 'direccion_facturacion', 'etiqueta' => 'Dirección', 'valor' => $fact?->direccion_facturacion, 'attrs' => 'maxlength="255"'])</div>
                <div>@include('componentes.campo', ['nombre' => 'condicion_pago_dias', 'etiqueta' => 'Días de pago', 'tipo' => 'number', 'valor' => $fact?->condicion_pago_dias, 'attrs' => 'min="0"'])</div>
                <div>@include('componentes.campo', ['nombre' => 'condicion_pago_texto', 'etiqueta' => 'Condición (N15…)', 'valor' => $fact?->condicion_pago_texto, 'attrs' => 'maxlength="20"'])</div>
            </div>
            <div class="fila">
                <div><label>Base de peso</label><select name="base_peso"><option value="cobrable" @selected(($fact?->base_peso ?? 'cobrable') === 'cobrable')>Kg cobrable</option><option value="bruto" @selected(($fact?->base_peso) === 'bruto')>Kg bruto</option></select></div>
                <div><label><input type="checkbox" name="cargos_automaticos" value="1" @checked($fact?->cargos_automaticos)> Generar cargos automáticamente al despachar</label></div>
            </div>
            <p style="margin-top:12px"><button class="btn" type="submit">Guardar</button></p>
        </form>
    @endif
@endsection
