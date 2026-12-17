{{-- Avianca / Tampa: tarifas de handling por kg con su historial y alta de una nueva. --}}
@extends('layouts.app')
@php $gestiona = auth()->user()->tienePermiso('avianca.tarifas.gestionar'); @endphp
@section('titulo', 'Tarifas de handling')

@section('contenido')
    <div class="cabecera"><div><h1>Tarifas de handling</h1><div class="sub">Tarifa por kilo que se cobra a la aerolínea. Una nueva deja reemplazada a la anterior; las liquidaciones ya hechas conservan la suya.</div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if($gestiona)
        <form method="POST" action="{{ route('avianca.tarifas.store') }}" class="tarjeta">@csrf<h2>Nueva tarifa (plana)</h2>
            <div class="fila"><div><label>Cliente</label><select name="cliente_id" required>@foreach($clientes as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach</select></div>
                <div><label>USD por kg</label><input type="number" step="0.0001" name="tarifa_kg" required></div><div><label>Plazo de pago (días)</label><input type="number" name="plazo_dias" value="15" required></div>
                <div><label>Vigente desde</label><input type="date" name="vigente_desde" required></div></div>
            <div class="fila"><div><label>Dirección de facturación</label><input name="direccion_facturacion" maxlength="200" size="40"></div><div><label>Identificación fiscal</label><input name="identificacion_fiscal" maxlength="30"></div></div>
            <button class="boton">Crear tarifa</button></form>
    @endif
    <div class="tarjeta tabla-wrap">
        <table><thead><tr><th>Cliente</th><th>Modo</th><th>USD/kg</th><th>Plazo</th><th>Desde</th><th>Hasta</th><th>Escalones (sin aplicar)</th><th>Estado</th></tr></thead><tbody>
        @foreach($tarifas as $t)
            <tr class="{{ $t->estaEn('reemplazada') ? 'anulado' : '' }}"><td>{{ $t->cliente->nombre }}</td><td>{{ $t->modo }}</td><td>{{ (float) $t->tarifa_kg }}</td><td>{{ $t->plazo_etiqueta }}</td>
                <td>{{ $t->vigente_desde?->format('d/m/Y') ?? '—' }}</td><td>{{ $t->vigente_hasta?->format('d/m/Y') ?? '—' }}</td>
                <td>@foreach($t->escalones as $e){{ number_format($e->desde_kg, 0, ',', '.') }}–{{ $e->hasta_kg >= 999999999 ? '∞' : number_format($e->hasta_kg, 0, ',', '.') }} kg: {{ (float) $e->tarifa_kg }}@if(! $loop->last) · @endif @endforeach</td><td>{{ $t->estado->nombre }}</td></tr>
        @endforeach
        </tbody></table>
        <p class="sub">Los escalones de volumen vienen de la referencia pero no se sabe cómo se aplican (nunca se usó el modo escalonado): se conservan sin calcular con ellos.</p>
    </div>
@endsection
