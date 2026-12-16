{{-- Pantalla de trabajo del split: caja de escaneo, avance, faltantes, ultimas lecturas y retiro manual con motivo. --}}
@extends('layouts.app')
@php $usuario = auth()->user(); $abierto = $s->estaEn('abierto'); @endphp
@section('titulo', 'Split #' . $s->id)

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.splits.index') }}">Splits</a> / #{{ $s->id }}</div>
    <div class="cabecera">
        <div>
            <h1>Split #{{ $s->id }} · <span class="mono">{{ $s->guia->awb_normalizado }}</span> <span class="etiqueta {{ $s->estado->codigo }}">{{ $s->estado->nombre }}</span></h1>
            <div class="sub">{{ $s->guia->booking->cliente->nombre }} · <a href="{{ route('aereo.manifiestos.show', $s->manifiesto_id) }}">manifiesto v{{ $s->manifiesto->version }}</a> · leídas {{ $r['leidas'] }} de {{ $r['esperadas'] }}</div>
        </div>
        <div class="acciones"><a class="btn secundario" href="{{ route('aereo.splits.informe', $s->id) }}" target="_blank">Informe</a></div>
    </div>
    @include('componentes.autoria', ['modelo' => $s])
    @include('componentes.acciones', ['modelo' => $s, 'ruta' => 'aereo.splits.accion'])

    @if($abierto && $usuario->tienePermiso('aereo.splits.modificar'))
        <form method="POST" class="tarjeta" action="{{ route('aereo.splits.escanear', $s->id) }}" style="margin-top:16px">
            @csrf
            <h2>Escanear bolsa</h2>
            <div class="fila"><div><input type="text" name="codigo" autofocus required maxlength="80" placeholder="Código de la bolsa"></div><div style="flex:0"><button class="btn" type="submit">Registrar</button></div></div>
            <input type="hidden" name="fuente" value="manual">
        </form>
    @endif

    <div class="grilla g-lateral" style="margin-top:16px">
        <div class="tarjeta tabla-wrap">
            <h2>Últimas lecturas</h2>
            <table>
                <thead><tr><th>Hora</th><th>Código</th><th>Resultado</th><th>Fuente</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                @forelse($lecturas as $l)
                    <tr class="{{ $l->estaEn('anulado') ? 'anulado' : '' }}">
                        <td>{{ $l->leido_en->format('d/m H:i:s') }}</td><td class="mono">{{ $l->codigo }}</td><td>{{ $l->resultado }}</td><td>{{ $l->fuente }}</td>
                        <td><span class="etiqueta {{ $l->estado->codigo }}">{{ $l->estado->nombre }}</span></td>
                        <td>
                            @if($abierto && $l->resultado === 'ok' && $l->estaEn('vigente') && $usuario->tienePermiso('aereo.splits.modificar'))
                                <form method="POST" action="{{ route('aereo.splits.retirar', $s->id) }}" class="en-linea">@csrf<input type="hidden" name="codigo" value="{{ $l->codigo }}"><input type="text" name="motivo" placeholder="Motivo" required maxlength="255"><button class="btn secundario" type="submit">Retirar</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="vacio">Todavía no hay lecturas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div>
            <div class="tarjeta">
                <h2>Avance</h2>
                <dl class="datos"><dt>Leídas</dt><dd>{{ $r['leidas'] }} / {{ $r['esperadas'] }}</dd><dt>Faltantes</dt><dd>{{ count($r['faltantes']) }}</dd><dt>Duplicadas</dt><dd>{{ $r['duplicadas'] }}</dd><dt>No encontradas</dt><dd>{{ $r['no_encontradas'] }}</dd></dl>
            </div>
            @if($r['faltantes'])<div class="tarjeta"><h2>Faltantes</h2><p class="mono">{{ implode(', ', array_slice($r['faltantes'], 0, 60)) }}@if(count($r['faltantes']) > 60) … (+{{ count($r['faltantes']) - 60 }})@endif</p></div>@endif
            @include('componentes.historial', ['historial' => $historial])
        </div>
    </div>
@endsection
