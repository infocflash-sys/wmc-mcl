{{-- Ficha de auditoria de un registro: correcciones con reversion y linea de tiempo con el antes/despues campo por campo. --}}
@extends('layouts.app')
@section('titulo', 'Historial de ' . $tabla . ' #' . $id)
@php
    $etiquetas = $def ? collect($def['campos'])->map(fn ($c) => $c['etiqueta'])->all() : [];
    $nombreEvento = ['crear' => 'Alta', 'modificar' => 'Modificación', 'cambio_estado' => 'Cambio de estado'];
    $valor = fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (is_bool($v) ? ($v ? 'sí' : 'no') : ($v === null ? '—' : (string) $v));
@endphp

@section('contenido')
    <div class="migas"><a href="{{ route('auditoria.index') }}">Auditoría</a> / {{ $tabla }} #{{ $id }}</div>
    <div class="cabecera"><div><h1>Historial de {{ $tabla }} #{{ $id }}</h1><div class="sub">{{ $eventos->count() }} movimiento(s) en la bitácora{{ $entidad ? ' · ' . $correcciones->count() . ' corrección(es)' : '' }}. Nada se borra ni se edita.</div></div>
        @if($def)<a class="btn secundario" href="{{ route($def['ruta_ficha'], isset($def['ficha_id']) ? $def['ficha_id']($def['modelo']::withoutGlobalScopes()->findOrFail($id)) : $id) }}">Ir a la ficha</a>@endif</div>
    @error('reversion')<div class="aviso error">{{ $message }}</div>@enderror

    @if($entidad)
        <div class="tarjeta tabla-wrap">
            <h2>Correcciones y reversiones</h2>
            <table>
                <thead><tr><th>Cuándo</th><th>Quién</th><th>Campo</th><th>Antes</th><th>Después</th><th>Motivo</th><th></th></tr></thead>
                <tbody>
                @forelse($correcciones as $c)
                    @php $reversion = $c->reversion(); $razon = $revertibles[$c->id] ?? null; @endphp
                    <tr class="{{ $reversion ? 'anulado' : '' }}">
                        <td>{{ $c->created_at->format('d/m/Y H:i') }}</td><td>{{ $c->usuario?->nombre ?? '—' }}</td>
                        <td>{{ $c->campo === '_estado' ? 'Estado (forzado)' : ($etiquetas[$c->campo] ?? $c->campo) }}</td>
                        <td class="mono">{{ $c->valor_anterior ?? '—' }}</td><td class="mono">{{ $c->valor_nuevo ?? '—' }}</td>
                        <td>{{ $c->motivo }}@if($c->revierte_id) <span class="etiqueta">reversión de #{{ $c->revierte_id }}</span>@endif @if($reversion) <span class="etiqueta cancelado">revertida en #{{ $reversion->id }}</span>@endif</td>
                        <td>
                            @if(! $reversion)
                                @if($razon === null)
                                    <details><summary class="btn secundario chico" style="display:inline-block">Revertir</summary>
                                        <form method="POST" action="{{ route('correcciones.revertir', $c->id) }}" style="margin-top:6px; display:flex; gap:4px">@csrf
                                            <input type="text" name="motivo" placeholder="Motivo (mín. 10)" required minlength="10" maxlength="500" style="width:190px"><button class="btn chico" type="submit">Confirmar</button></form></details>
                                @else
                                    <span class="suave" style="font-size:12px" title="{{ $razon }}">No revertible: {{ $razon }}</span>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="vacio">Este registro nunca fue corregido.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif

    <div class="tarjeta">
        <h2>Línea de tiempo</h2>
        <ul class="linea">
        @forelse($eventos as $e)
            <li>
                <strong>{{ $nombreEvento[$e->evento] ?? $e->evento }}</strong> <span class="cuando">· {{ $e->created_at->format('d/m/Y H:i:s') }} UTC · {{ $e->usuario_nombre ?? 'sistema' }}@if($e->usuario_email) ({{ $e->usuario_email }})@endif · {{ $e->direccion_ip }}</span>
                @if($e->motivo)<div>Motivo: {{ $e->motivo }}</div>@endif
                @php $antes = $e->valores_anteriores ?? []; $despues = $e->valores_nuevos ?? []; $campos = array_unique(array_merge(array_keys($antes), array_keys($despues))); @endphp
                @if($campos)
                    <table style="margin-top:6px"><thead><tr><th>Campo</th><th>Antes</th><th>Después</th></tr></thead><tbody>
                    @foreach($campos as $campo)
                        <tr><td>{{ $etiquetas[$campo] ?? $campo }}</td><td class="mono">{{ array_key_exists($campo, $antes) ? $valor($antes[$campo]) : '—' }}</td><td class="mono">{{ array_key_exists($campo, $despues) ? $valor($despues[$campo]) : '—' }}</td></tr>
                    @endforeach
                    </tbody></table>
                @endif
            </li>
        @empty
            <li>No hay movimientos auditados para este registro.</li>
        @endforelse
        </ul>
    </div>
@endsection
