{{-- Reglas que bloquean la correccion segun el estado (propio o de una entidad relacionada). --}}
@extends('layouts.app')
@section('titulo', 'Puntos de no retorno')
@php $edita = auth()->user()->tienePermiso('administracion.puntos_no_retorno.modificar'); @endphp

@section('contenido')
    <div class="cabecera"><div><h1>Puntos de no retorno</h1><div class="sub">Desde qué estado deja de poder corregirse un registro. Se desactivan, no se borran; los cambios quedan auditados.</div></div></div>

    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Se corrige</th><th>Cuando el estado de…</th><th>es</th><th>Campo</th><th>Mensaje que ve el usuario</th><th>Situación</th></tr></thead>
            <tbody>
            @foreach($reglas as $r)
                <tr class="{{ $r->estado->codigo === 'inactivo' ? 'anulado' : '' }}">
                    <td>{{ $defs[$r->entidad_objetivo]['etiqueta'] ?? $r->entidad_objetivo }}</td>
                    <td class="mono">{{ $r->entidad_estado }}</td>
                    <td><span class="etiqueta {{ $r->estadoBloqueante->codigo }}">{{ $r->estadoBloqueante->nombre }}</span></td>
                    <td>{{ $r->campo === null ? 'Todos' : ($r->campo === '_estado' ? 'Forzar estado' : ($defs[$r->entidad_objetivo]['campos'][$r->campo]['etiqueta'] ?? $r->campo)) }}</td>
                    <td>{{ $r->descripcion }}</td>
                    <td>
                        <span class="etiqueta {{ $r->estado->codigo }}">{{ $r->estado->nombre }}</span>
                        @if($edita)
                            @php $a = $r->estado->codigo === 'activo' ? ['inactivo', 'Desactivar'] : ['activo', 'Activar']; @endphp
                            <form method="POST" action="{{ route('puntos_no_retorno.estado', $r) }}" style="display:flex; gap:4px; margin-top:4px">@csrf
                                <input type="hidden" name="estado" value="{{ $a[0] }}"><input type="text" name="motivo" placeholder="Motivo" required style="width:110px"><button class="btn secundario chico" type="submit">{{ $a[1] }}</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    @if(auth()->user()->tienePermiso('administracion.puntos_no_retorno.crear'))
        <form method="POST" class="tarjeta" action="{{ route('puntos_no_retorno.store') }}">
            @csrf
            <h2>Nueva regla</h2>
            @foreach(['combinacion', 'estado_bloqueante_id', 'campo', 'descripcion'] as $c)@error($c)<div class="error-campo">{{ $message }}</div>@enderror @endforeach
            <div class="fila">
                <div><label>Qué se corrige y de quién se mira el estado</label>
                    <select name="combinacion" required>@foreach($combinaciones as $k => $t)<option value="{{ $k }}" @selected(old('combinacion') === $k)>{{ $t }}</option>@endforeach</select></div>
                <div><label>Estado a partir del cual se bloquea</label>
                    <select name="estado_bloqueante_id" required>@foreach($estadosPorEntidad as $entidad => $estados)<optgroup label="{{ $entidad }}">@foreach($estados as $e)<option value="{{ $e->id }}">{{ $e->nombre }}</option>@endforeach</optgroup>@endforeach</select>
                    <div class="ayuda">Debe pertenecer a la entidad elegida a la izquierda.</div></div>
                <div><label>Campo (vacío = todos)</label><input type="text" name="campo" value="{{ old('campo') }}" maxlength="60" placeholder="ej. peso_bruto_kg o _estado"></div>
            </div>
            <label>Mensaje para quien intente corregir (mínimo 10 caracteres)</label>
            <input type="text" name="descripcion" value="{{ old('descripcion') }}" required minlength="10" maxlength="255" placeholder="La guía ya fue despachada: deshaga el despacho antes de corregirla.">
            <p style="margin-top:14px"><button class="btn" type="submit">Crear regla</button></p>
        </form>
    @endif
@endsection
