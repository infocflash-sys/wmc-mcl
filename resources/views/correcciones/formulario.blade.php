{{-- Correccion controlada de un registro: bloqueos vigentes, campos, forzado de estado e historial. --}}
@extends('layouts.app')
@section('titulo', 'Corregir ' . $def['etiqueta'])

@section('contenido')
    <div class="migas"><a href="{{ route($def['ruta_ficha'], isset($def['ficha_id']) ? $def['ficha_id']($registro) : $registro->id) }}">{{ $def['etiqueta'] }} #{{ $registro->id }}</a> / Corrección controlada</div>
    <div class="cabecera">
        <div><h1>Corrección controlada</h1><div class="sub">{{ $resumen }} · estado actual: <span class="etiqueta {{ $registro->estado->codigo }}">{{ $registro->estado->nombre }}</span></div></div>
        <a class="btn secundario" href="{{ route($def['ruta_ficha'], isset($def['ficha_id']) ? $def['ficha_id']($registro) : $registro->id) }}">Volver a la ficha</a>
    </div>

    <div class="aviso atencion">Herramienta de contingencia: cada cambio exige motivo, valida las reglas del negocio y queda en un libro inmutable con el valor anterior. Pasado un <strong>punto de no retorno</strong> ya no se corrige.</div>
    @error('correccion')<div class="aviso error">{{ $message }}</div>@enderror
    @foreach($bloqueos as $b)<div class="aviso error"><strong>Bloqueado:</strong> {{ $b }}</div>@endforeach

    @if($puedeCorregir)
        <form method="POST" class="tarjeta" action="{{ route('correcciones.aplicar', [$entidad, $registro->id]) }}">
            @csrf
            <h2>Corregir datos</h2>
            <p class="ayuda">Modifique solo lo que esté mal; los campos que no cambie se ignoran.</p>
            <div class="grilla g2">
            @foreach($def['campos'] as $campo => $cfg)
                <div>
                    <label for="{{ $campo }}">{{ $cfg['etiqueta'] }}</label>
                    @php $actual = old($campo, $registro->{$campo}); @endphp
                    @if($cfg['tipo'] === 'booleano')
                        <input type="hidden" name="{{ $campo }}" value="0">
                        <label class="check" style="margin:4px 0"><input type="checkbox" id="{{ $campo }}" name="{{ $campo }}" value="1" @checked($actual) @disabled(count($bloqueos) > 0)> Sí</label>
                    @elseif($cfg['tipo'] === 'seleccion')
                        <select id="{{ $campo }}" name="{{ $campo }}" @disabled(count($bloqueos) > 0)>
                            @foreach($opciones[$campo] as $valor => $texto)<option value="{{ $valor }}" @selected((string) $actual === (string) $valor)>{{ $texto }}</option>@endforeach
                            @unless(array_key_exists($registro->{$campo}, $opciones[$campo]))<option value="{{ $registro->{$campo} }}" selected>(actual) #{{ $registro->{$campo} }}</option>@endunless
                        </select>
                    @else
                        <input type="{{ in_array($cfg['tipo'], ['entero', 'decimal']) ? 'number' : 'text' }}" id="{{ $campo }}" name="{{ $campo }}" value="{{ $cfg['tipo'] === 'decimal' ? (float) $actual : $actual }}" step="{{ $cfg['tipo'] === 'decimal' ? '0.001' : '1' }}" @disabled(count($bloqueos) > 0)>
                    @endif
                    @if(! empty($cfg['ayuda']))<div class="ayuda">{{ $cfg['ayuda'] }}</div>@endif
                    @error($campo)<div class="error-campo">{{ $message }}</div>@enderror
                </div>
            @endforeach
            </div>
            <label for="motivo">Motivo de la corrección (obligatorio, mínimo 10 caracteres)</label>
            <textarea id="motivo" name="motivo" required minlength="10" maxlength="500" @disabled(count($bloqueos) > 0)>{{ old('motivo') }}</textarea>
            @error('motivo')<div class="error-campo">{{ $message }}</div>@enderror
            <p style="margin-top:14px"><button class="btn" type="submit" @disabled(count($bloqueos) > 0)>Aplicar corrección</button></p>
        </form>
    @endif

    @if($puedeCorregir)
        @include('correcciones._documentos')
    @endif

    @if($puedeForzar)
        <form method="POST" class="tarjeta" action="{{ route('correcciones.estado', [$entidad, $registro->id]) }}">
            @csrf
            <h2>Forzar estado (fuera del circuito)</h2>
            <p class="ayuda">Salta la máquina de estados: úselo solo si el circuito normal no alcanza. Queda en el historial como «[FORZADO]».</p>
            @error('estado')<div class="error-campo">{{ $message }}</div>@enderror
            <div class="fila">
                <div><label for="estado">Nuevo estado</label>
                    <select id="estado" name="estado" required @disabled(count($bloqueos) > 0)>@foreach($estados as $e)<option value="{{ $e->codigo }}">{{ $e->nombre }}</option>@endforeach</select></div>
                <div style="flex:2"><label for="motivo_estado">Motivo (mínimo 10 caracteres)</label>
                    <input type="text" id="motivo_estado" name="motivo" required minlength="10" maxlength="500" @disabled(count($bloqueos) > 0)></div>
            </div>
            <p style="margin-top:14px"><button class="btn peligro" type="submit" @disabled(count($bloqueos) > 0)>Forzar estado</button></p>
        </form>
    @endif

    <div class="tarjeta tabla-wrap">
        <h2>Correcciones anteriores de este registro</h2>
        @if(auth()->user()->tienePermiso('administracion.auditoria.ver'))<p class="ayuda">Para revertir una corrección o ver el antes y después completo, abra el <a href="{{ route('auditoria.registro', [(new ($def['modelo']))->getTable(), $registro->id]) }}">historial completo del registro</a>.</p>@endif
        <table>
            <thead><tr><th>Cuándo</th><th>Quién</th><th>Campo</th><th>Antes</th><th>Después</th><th>Motivo</th></tr></thead>
            <tbody>
            @forelse($historial as $h)
                <tr>
                    <td>{{ $h->created_at->format('d/m/Y H:i') }}</td><td>{{ $h->usuario?->nombre ?? '—' }}</td>
                    <td>{{ $h->campo === '_estado' ? 'Estado (forzado)' : ($def['campos'][$h->campo]['etiqueta'] ?? $h->campo) }}</td>
                    <td class="mono">{{ $h->valor_anterior ?? '—' }}</td><td class="mono">{{ $h->valor_nuevo ?? '—' }}</td><td>{{ $h->motivo }}@if($h->revierte_id) <span class="etiqueta">reversión</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="vacio">Este registro nunca fue corregido.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
