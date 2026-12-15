{{-- Estados y transiciones de un tipo de elemento: alta, renombre, activacion y habilitacion de transiciones. --}}
@extends('layouts.app')
@section('titulo', 'Estados de ' . $entidad)
@php
    $u = auth()->user();
    $puedeEditar = $u->tienePermiso('administracion.estados.modificar');
    $puedeCrear = $u->tienePermiso('administracion.estados.crear');
    $puedeTransiciones = $u->tienePermiso('administracion.estados.transiciones');
    $activos = $estados->where('activo', true);
@endphp

@section('contenido')
    <div class="migas"><a href="{{ route('estados.index') }}">Estados</a> / {{ $entidad }}</div>
    <div class="cabecera"><h1>Estados de «{{ $entidad }}»</h1></div>
    @if($esLibre)<div class="aviso atencion">Esta entidad es de <strong>estado libre</strong>: cualquier cambio de estado es válido. Para darle un circuito, lo declara el módulo que la usa.</div>@endif

    <div class="tarjeta tabla-wrap">
        <h2>Estados</h2>
        <table>
            <thead><tr><th>Estado</th><th>Código</th><th class="derecha">Elementos</th><th>Tipo</th><th>Situación</th><th></th></tr></thead>
            <tbody>
            @foreach($estados as $e)
                <tr class="{{ $e->activo ? '' : 'anulado' }}">
                    <td>
                        @if($puedeEditar)
                            <form method="POST" action="{{ route('estados.update', [$entidad, $e->id]) }}" style="display:flex; gap:6px; flex-wrap:wrap">
                                @csrf @method('PUT')
                                <input type="text" name="nombre" value="{{ $e->nombre }}" required maxlength="80" style="width:170px">
                                <input type="text" name="descripcion" value="{{ $e->descripcion }}" placeholder="Descripción" maxlength="255" style="width:200px">
                                @unless($e->es_sistema)
                                    <input type="hidden" name="es_final_presente" value="1">
                                    <label class="check" style="margin:0"><input type="checkbox" name="es_final" value="1" @checked($e->es_final)> final</label>
                                @endunless
                                <button class="btn secundario chico" type="submit">Guardar</button>
                            </form>
                        @else
                            <strong>{{ $e->nombre }}</strong><div class="suave">{{ $e->descripcion }}</div>
                        @endif
                    </td>
                    <td class="mono">{{ $e->codigo }}</td>
                    <td class="derecha">{{ $usos[$e->id] ?? 0 }}</td>
                    <td>{{ $e->es_sistema ? 'de sistema' : 'propio' }}{{ $e->es_final ? ' · final' : '' }}</td>
                    <td><span class="etiqueta {{ $e->activo ? 'activo' : 'inactivo' }}">{{ $e->activo ? 'Activo' : 'Desactivado' }}</span></td>
                    <td>
                        @if($puedeEditar && ! ($e->es_sistema && $e->activo))
                            <form method="POST" action="{{ route('estados.activo', [$entidad, $e->id]) }}" style="display:flex; gap:6px">
                                @csrf <input type="hidden" name="activo" value="{{ $e->activo ? 0 : 1 }}">
                                <input type="text" name="motivo" placeholder="Motivo" required style="width:130px">
                                <button class="btn secundario chico" type="submit">{{ $e->activo ? 'Desactivar' : 'Activar' }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    @if($puedeCrear)
        <form method="POST" class="tarjeta" action="{{ route('estados.store', $entidad) }}">
            @csrf
            <h2>Nuevo estado</h2>
            <div class="fila">
                <div>@include('componentes.campo', ['nombre' => 'codigo', 'etiqueta' => 'Código', 'requerido' => true, 'ayuda' => 'No se puede cambiar después.', 'attrs' => 'maxlength="40"'])</div>
                <div>@include('componentes.campo', ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'requerido' => true, 'attrs' => 'maxlength="80"'])</div>
                <div>@include('componentes.campo', ['nombre' => 'descripcion', 'etiqueta' => 'Descripción', 'attrs' => 'maxlength="255"'])</div>
            </div>
            <label class="check"><input type="checkbox" name="es_final" value="1"> Estado final (de él ya no se vuelve)</label>
            <p style="margin-top:14px"><button class="btn" type="submit">Crear estado</button></p>
        </form>
    @endif

    <div class="tarjeta tabla-wrap">
        <h2>Transiciones permitidas</h2>
        @error('accion')<div class="aviso error">{{ $message }}</div>@enderror
        <table>
            <thead><tr><th>Desde</th><th>Hacia</th><th>Motivo</th><th>Situación</th><th></th></tr></thead>
            <tbody>
            @forelse($transiciones as $t)
                <tr class="{{ $t->activa ? '' : 'anulado' }}">
                    <td>{{ $t->origen }}</td><td>→ {{ $t->destino }}</td>
                    <td>{{ $t->requiere_motivo ? 'Obligatorio' : 'Opcional' }}</td>
                    <td><span class="etiqueta {{ $t->activa ? 'activo' : 'inactivo' }}">{{ $t->activa ? 'Permitida' : 'Desactivada' }}</span></td>
                    <td>
                        @if($puedeTransiciones)
                            <form method="POST" action="{{ route('estados.transiciones.update', [$entidad, $t->id]) }}" style="display:flex; gap:6px; flex-wrap:wrap">
                                @csrf
                                <select name="accion" style="width:auto">
                                    @if($t->activa)<option value="desactivar">Desactivar</option>@else<option value="activar">Reactivar</option>@endif
                                    @if($t->requiere_motivo)<option value="motivo_no">Motivo opcional</option>@else<option value="motivo_si">Motivo obligatorio</option>@endif
                                </select>
                                <input type="text" name="motivo" placeholder="Por qué" required style="width:150px">
                                <button class="btn secundario chico" type="submit">Aplicar</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="vacio">Sin transiciones declaradas (estado libre).</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($puedeTransiciones && ! $esLibre)
        <form method="POST" class="tarjeta" action="{{ route('estados.transiciones.store', $entidad) }}">
            @csrf
            <h2>Habilitar una transición</h2>
            @error('origen_id')<div class="error-campo">{{ $message }}</div>@enderror
            <div class="fila">
                <div><label>Desde</label><select name="origen_id" required>@foreach($activos->where('es_final', false) as $e)<option value="{{ $e->id }}">{{ $e->nombre }}</option>@endforeach</select></div>
                <div><label>Hacia</label><select name="destino_id" required>@foreach($activos as $e)<option value="{{ $e->id }}">{{ $e->nombre }}</option>@endforeach</select></div>
            </div>
            <label class="check"><input type="checkbox" name="requiere_motivo" value="1" checked> Exigir motivo al hacer este cambio</label>
            <p style="margin-top:14px"><button class="btn" type="submit">Habilitar</button></p>
        </form>
    @endif
@endsection
