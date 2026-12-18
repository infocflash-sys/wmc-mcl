{{-- Avianca / Tampa: ficha de una liquidacion de handling con vuelos, lineas por guia, cargos y acciones por estado. --}}
@extends('layouts.app')
@php
    $u = auth()->user(); $genera = $u->tienePermiso('avianca.liquidaciones.generar'); $aprueba = $u->tienePermiso('avianca.liquidaciones.aprobar'); $anula = $u->tienePermiso('avianca.liquidaciones.anular');
    $borrador = $liq->estaEn('borrador'); $viva = ! $liq->estaEn('anulada');
@endphp
@section('titulo', 'Liquidación ' . $liq->numero)

@section('contenido')
    <div class="migas"><a href="{{ route('avianca.liquidaciones.index') }}">Liquidaciones de handling</a> / {{ $liq->numero }}</div>
    <div class="cabecera"><div><h1>{{ $liq->numero }}</h1><div class="sub">{{ $liq->cliente->nombre }} · {{ $liq->periodo_etiqueta }} · origen {{ $liq->origen_tipo }} · <span class="etiqueta {{ $liq->estado->codigo }}">{{ $liq->estado->nombre }}</span></div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if($liq->motivo_anulacion)<div class="aviso atencion">Anulada: {{ $liq->motivo_anulacion }}</div>@endif
    @if($liq->origen_tipo === 'externa')<div class="aviso atencion">Factura real cargada en la referencia sin detalle por guía: solo se conservan sus totales.</div>@endif

    <div class="tarjeta">
        <h2>Total USD {{ number_format((float) $liq->total, 2, ',', '.') }}</h2>
        <p>Kilos: {{ number_format((float) $liq->kg_total, 3, ',', '.') }} · Tarifa: {{ $liq->tarifa_kg !== null ? (float) $liq->tarifa_kg . ' USD/kg' : '—' }} · Subtotal: {{ number_format((float) $liq->subtotal, 2, ',', '.') }} · Ajuste: {{ number_format((float) $liq->ajuste, 2, ',', '.') }} {{ $liq->ajuste_nota }}</p>
        <p>Emitida: {{ $liq->emitida_el?->format('d/m/Y') ?? '—' }} · Vence: {{ $liq->vence_el?->format('d/m/Y') ?? '—' }} · Vuelos: {{ $liq->vuelos->count() }} · Referencia: {{ $liq->referencia }}</p>
        @if($aprueba && $viva)
            <div class="fila">
                @if($borrador)<form method="POST" action="{{ route('avianca.liquidaciones.estado', [$liq->id, 'revisar']) }}">@csrf<button class="boton">Marcar revisada</button></form>@endif
                @if($liq->estaEn('revisada'))<form method="POST" action="{{ route('avianca.liquidaciones.estado', [$liq->id, 'emitir']) }}">@csrf<button class="boton">Emitir</button></form>
                    <form method="POST" action="{{ route('avianca.liquidaciones.estado', [$liq->id, 'reabrir']) }}" class="fila">@csrf<input name="motivo" placeholder="Motivo" required minlength="5"><button class="boton secundario">Reabrir</button></form>@endif
                @if($anula)<form method="POST" action="{{ route('avianca.liquidaciones.estado', [$liq->id, 'anular']) }}" class="fila">@csrf<input name="motivo" placeholder="Motivo de la anulación" required minlength="5"><button class="boton secundario">Anular</button></form>@endif
            </div>
        @endif
    </div>

    <div class="tarjeta tabla-wrap">
        <h2>Vuelos</h2>
        <table><thead><tr><th>Vuelo</th><th>Fecha</th><th>Kilos</th></tr></thead><tbody>
        @foreach($liq->vuelos as $v)<tr><td>{{ $v->numero_vuelo }}</td><td>{{ $v->fecha?->format('d/m/Y') }}</td><td>{{ number_format((float) $v->kg_total, 0, ',', '.') }}</td></tr>@endforeach
        </tbody></table>
    </div>

    <div class="tarjeta tabla-wrap">
        <h2>Guías ({{ $liq->lineas->count() }})</h2>
        <table><thead><tr><th>Vuelo</th><th>AWB</th><th>Bruto kg</th><th>Facturable kg</th><th>USD/kg</th><th>Total</th><th>Estado</th>@if($genera && $borrador)<th></th>@endif</tr></thead><tbody>
        @foreach($liq->lineas as $l)
            <tr class="{{ $l->estaEn('excluida') ? 'anulado' : '' }}"><td>{{ $l->numero_vuelo }}</td><td>{{ $l->awb_numero }}</td><td>{{ (float) $l->kg_bruto }}</td><td>{{ (float) $l->kg_facturable }}</td><td>{{ (float) $l->tarifa_kg }}</td><td>{{ number_format((float) $l->total, 2, ',', '.') }}</td><td>{{ $l->estado->nombre }}</td>
                @if($genera && $borrador)<td>@if($l->estaEn('vigente'))<form method="POST" action="{{ route('avianca.liquidaciones.excluir', [$liq->id, $l->id]) }}" class="fila">@csrf<input name="motivo" placeholder="Motivo" required minlength="5" size="14"><button class="boton secundario">Excluir</button></form>@endif</td>@endif</tr>
        @endforeach
        </tbody></table>
    </div>

    <div class="tarjeta tabla-wrap">
        <h2>Cargos manuales</h2>
        <table><thead><tr><th>Descripción</th><th>Cantidad</th><th>Tarifa</th><th>Total</th></tr></thead><tbody>
        @forelse($liq->cargos as $c)<tr><td>{{ $c->descripcion }}</td><td>{{ (float) $c->cantidad }}</td><td>{{ (float) $c->tarifa }}</td><td>{{ number_format((float) $c->total, 2, ',', '.') }}</td></tr>@empty<tr><td colspan="4">Sin cargos manuales.</td></tr>@endforelse
        </tbody></table>
        @if($genera && $borrador)
            <form method="POST" action="{{ route('avianca.liquidaciones.cargo', $liq->id) }}" class="fila">@csrf<div><label>Descripción</label><input name="descripcion" required maxlength="200"></div>
                <div><label>Cantidad</label><input type="number" step="0.001" name="cantidad" required></div><div><label>Tarifa USD</label><input type="number" step="0.0001" name="tarifa" required></div><div><button class="boton">Agregar cargo</button></div></form>
        @endif
    </div>
    @include('correcciones._enlace', ['entidad' => 'avi_liquidacion', 'id' => $liq->id])
@endsection
