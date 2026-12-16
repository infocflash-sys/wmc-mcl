{{-- Tarifario: catalogo de conceptos (lista general) y clientes con sus tarifas vigentes. --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('aereo.tarifario.modificar'); @endphp
@section('titulo', 'Tarifario')

@section('contenido')
    <div class="cabecera"><div><h1>Tarifario</h1><div class="sub">Lo que MCL cobra a cada cliente. Cada cambio de precio crea una versión con vigencia; el historial se conserva.</div></div></div>
    <div class="grilla g-lateral">
        <div class="tarjeta tabla-wrap">
            <h2>Clientes</h2>
            <table>
                <thead><tr><th>Cliente</th><th>Tarifas vigentes</th></tr></thead>
                <tbody>@foreach($clientes as $c)<tr><td><a href="{{ route('aereo.tarifario.cliente', $c->id) }}">{{ $c->nombre }}</a></td><td>{{ $conteo[$c->id] ?? 0 }}</td></tr>@endforeach</tbody>
            </table>
        </div>
        <div>
            <div class="tarjeta tabla-wrap">
                <h2>Conceptos (lista general)</h2>
                <table>
                    <thead><tr><th>Concepto</th><th>Categoría</th><th>Unidad</th><th>Lista (USD)</th><th>Mínimo</th></tr></thead>
                    <tbody>@foreach($conceptos as $c)<tr class="{{ $c->estaEn('inactivo') ? 'anulado' : '' }}"><td>{{ $c->nombre }}</td><td>{{ $c->categoria ?: '—' }}</td><td>{{ $unidades[$c->unidad] ?? $c->unidad }}</td><td>{{ $c->tarifa_lista !== null ? number_format($c->tarifa_lista, 4, ',', '.') : '—' }}</td><td>{{ $c->cargo_minimo !== null ? number_format($c->cargo_minimo, 2, ',', '.') : '—' }}</td></tr>@endforeach</tbody>
                </table>
            </div>
            @if($puede)
                <form method="POST" class="tarjeta" action="{{ route('aereo.tarifario.concepto') }}">
                    @csrf<h2>Nuevo concepto</h2>
                    <div class="fila">
                        <div>@include('componentes.campo', ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'requerido' => true, 'attrs' => 'maxlength="120"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'categoria', 'etiqueta' => 'Categoría', 'attrs' => 'maxlength="30"'])</div>
                    </div>
                    <div class="fila">
                        <div><label>Unidad *</label><select name="unidad" required>@foreach($unidades as $k => $n)<option value="{{ $k }}">{{ $n }}</option>@endforeach</select></div>
                        <div>@include('componentes.campo', ['nombre' => 'tarifa_lista', 'etiqueta' => 'Precio de lista', 'tipo' => 'number', 'attrs' => 'min="0" step="0.0001"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'cargo_minimo', 'etiqueta' => 'Cargo mínimo', 'tipo' => 'number', 'attrs' => 'min="0" step="0.01"'])</div>
                    </div>
                    <p style="margin-top:12px"><button class="btn" type="submit">Crear concepto</button></p>
                </form>
            @endif
        </div>
    </div>
@endsection
