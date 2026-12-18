{{-- Avianca / Tampa: ficha de un vuelo de handling con sus guias, etiquetas de pallet y acciones. --}}
@extends('layouts.app')
@php
    $opera = auth()->user()->tienePermiso('avianca.operacion.operar'); $abierto = $vuelo->estaEn('abierto');
    $activas = $vuelo->guias->filter(fn ($g) => $g->estaEn('activa'));
@endphp
@section('titulo', 'Vuelo ' . $vuelo->numero_vuelo)

@section('contenido')
    <div class="migas"><a href="{{ route('avianca.vuelos.index') }}">Vuelos de handling</a> / {{ $vuelo->numero_vuelo }}</div>
    <div class="cabecera"><div><h1>{{ $vuelo->numero_vuelo }}</h1><div class="sub">{{ $vuelo->salida_en?->format('d/m/Y H:i') }} · {{ $vuelo->origen }} → {{ $vuelo->destino ?: '—' }} · <span class="etiqueta {{ $vuelo->estado->codigo }}">{{ $vuelo->estado->nombre }}</span></div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if($vuelo->motivo_cancelacion)<div class="aviso atencion">Cancelado: {{ $vuelo->motivo_cancelacion }}</div>@endif
    @if($liquidado)<div class="aviso atencion">Incluido en la liquidación <a href="{{ route('avianca.liquidaciones.show', $liquidado->liquidacion_id) }}">{{ $liquidado->liquidacion->numero }}</a>: no se puede reabrir ni cancelar.</div>@endif

    @if($opera && ! $liquidado)
        <div class="tarjeta fila">
            @if($abierto)<form method="POST" action="{{ route('avianca.vuelos.cambiar', [$vuelo->id, 'despachar']) }}">@csrf<button class="boton">Despachar vuelo</button></form>@endif
            @if($abierto || $vuelo->estaEn('despachado'))
                <form method="POST" action="{{ route('avianca.vuelos.cambiar', [$vuelo->id, $abierto ? 'cancelar' : 'reabrir']) }}" class="fila">@csrf
                    <div><input name="motivo" placeholder="Motivo" required minlength="5" maxlength="255"></div><div><button class="boton secundario">{{ $abierto ? 'Cancelar vuelo' : 'Reabrir' }}</button></div></form>
            @endif
        </div>
    @endif

    <div class="tarjeta tabla-wrap">
        <h2>Guías ({{ $activas->count() }}) · {{ number_format($activas->sum('peso_bruto_kg'), 0, ',', '.') }} kg brutos</h2>
        <table><thead><tr><th>AWB</th><th>Piezas</th><th>Bruto kg</th><th>Facturable kg</th><th>Agente</th><th>Consignatario</th><th>Estado</th>@if($opera && $abierto)<th></th>@endif</tr></thead><tbody>
        @foreach($vuelo->guias as $g)
            <tr class="{{ $g->estaEn('retirada') ? 'anulado' : '' }}"><td>{{ $g->awb_numero }}@unless($g->facturable) <small>(no facturable)</small>@endunless</td><td>{{ $g->piezas }}</td><td>{{ (float) $g->peso_bruto_kg }}</td>
                <td>{{ $g->estaEn('activa') ? $servicio->kilosFacturables($g) : '—' }}</td><td>{{ $g->agente }}</td><td>{{ $g->consignatario }}</td><td>{{ $g->estado->nombre }}</td>
                @if($opera && $abierto)<td>@if($g->estaEn('activa'))<form method="POST" action="{{ route('avianca.vuelos.retirar', [$vuelo->id, $g->id]) }}" class="fila">@csrf<input name="motivo" placeholder="Motivo" required minlength="5" size="14"><button class="boton secundario">Retirar</button></form>@endif</td>@endif</tr>
        @endforeach
        </tbody></table>
        @if($opera && $abierto)
            <form method="POST" action="{{ route('avianca.vuelos.guia', $vuelo->id) }}" class="fila">@csrf
                <div><label>AWB</label><input name="awb_numero" placeholder="729-95664446" required size="13"></div><div><label>Piezas</label><input type="number" name="piezas" min="0" size="4"></div>
                <div><label>Bruto kg</label><input type="number" step="0.001" name="peso_bruto_kg" min="0" required></div><div><label>Agente</label><input name="agente" maxlength="120"></div>
                <div><label>Consignatario</label><input name="consignatario" maxlength="120"></div><div><button class="boton">Agregar guía</button></div></form>
        @endif
    </div>

    <div class="tarjeta tabla-wrap">
        <h2>Etiquetas de pallet ({{ $vuelo->palletTags->count() }})</h2>
        <table><thead><tr><th>Pallet</th><th>Fecha</th><th>Destino</th><th>Piezas</th><th>Kilos</th><th>Guías</th><th>Estado</th>@if($opera && $abierto)<th></th>@endif</tr></thead><tbody>
        @foreach($vuelo->palletTags as $t)
            <tr class="{{ $t->estaEn('duplicado') ? 'anulado' : '' }}"><td>{{ $t->pallet_numero }}</td><td>{{ $t->fecha?->format('d/m/Y') }}</td><td>{{ $t->destino }}</td><td>{{ $t->piezas_total }}</td><td>{{ (float) $t->peso_total_kg }}</td>
                <td>{{ $t->lineas->pluck('awb_numero')->unique()->count() }}</td><td>{{ $t->estado->nombre }}</td>
                @if($opera && $abierto)<td><form method="POST" action="{{ route('avianca.vuelos.duplicado', [$vuelo->id, $t->id]) }}" class="fila">@csrf<input name="motivo" placeholder="Motivo" required minlength="5" size="14"><button class="boton secundario">{{ $t->estaEn('activo') ? 'Duplicado' : 'Reactivar' }}</button></form></td>@endif</tr>
        @endforeach
        </tbody></table>
        @if($opera && $abierto)
            <form method="POST" action="{{ route('avianca.vuelos.pallet', $vuelo->id) }}">@csrf
                <div class="fila"><div><label>Pallet</label><input name="pallet_numero" required maxlength="30"></div><div><label>Destino</label><input name="destino" maxlength="3" size="3"></div><div><label>Fecha</label><input type="date" name="fecha"></div></div>
                <label>Líneas (una por renglón: AWB piezas kilos)</label><textarea name="lineas" rows="3" required placeholder="729-95664446 52 1189,9">{{ old('lineas') }}</textarea>
                <button class="boton">Cargar etiqueta</button></form>
        @endif
    </div>
    @include('correcciones._enlace', ['entidad' => 'avi_vuelo', 'id' => $vuelo->id])
@endsection
