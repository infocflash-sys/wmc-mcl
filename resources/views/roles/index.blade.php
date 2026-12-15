{{-- Lista de roles con ambito, cantidad de permisos y usuarios, y activar/desactivar con motivo. --}}
@extends('layouts.app')
@section('titulo', 'Roles')

@section('contenido')
    <div class="cabecera">
        <div><h1>Roles y permisos</h1><div class="sub">Un rol agrupa permisos; el usuario recibe los de todos sus roles activos.</div></div>
        @if(auth()->user()->tienePermiso('administracion.roles.crear'))
            <a class="btn" href="{{ route('roles.create') }}">Nuevo rol</a>
        @endif
    </div>

    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Rol</th><th>Código</th><th>Ámbito</th><th class="derecha">Permisos</th><th class="derecha">Usuarios</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @foreach($roles as $rol)
                <tr class="{{ $rol->estado->codigo === 'inactivo' ? 'anulado' : '' }}">
                    <td><strong>{{ $rol->nombre }}</strong>@if($rol->esProtegido()) <span class="etiqueta">del sistema</span>@endif<div class="suave">{{ $rol->descripcion }}</div></td>
                    <td class="mono">{{ $rol->codigo }}</td>
                    <td>{{ $rol->ambito === 'cliente' ? 'Cliente' : 'Interno' }}</td>
                    <td class="derecha">{{ $rol->permisos->count() }}</td>
                    <td class="derecha">{{ $usuariosPorRol[$rol->id] ?? 0 }}</td>
                    <td><span class="etiqueta {{ $rol->estado->codigo }}">{{ $rol->estado->nombre }}</span></td>
                    <td>
                        @if(auth()->user()->tienePermiso('administracion.roles.modificar') || auth()->user()->tienePermiso('administracion.roles.asignar_permisos'))
                            <a href="{{ route('roles.edit', $rol) }}">{{ $rol->esProtegido() ? 'Ver' : 'Editar' }}</a>
                        @endif
                        @if(! $rol->esProtegido() && auth()->user()->tienePermiso('administracion.roles.cambiar_estado'))
                            @php $a = $rol->estado->codigo === 'activo' ? ['inactivo', 'Desactivar'] : ['activo', 'Activar']; @endphp
                            <form method="POST" action="{{ route('roles.estado', $rol) }}" style="display:flex; gap:6px; margin-top:6px">
                                @csrf <input type="hidden" name="estado" value="{{ $a[0] }}">
                                <input type="text" name="motivo" placeholder="Motivo (obligatorio)" required>
                                <button class="btn secundario chico" type="submit">{{ $a[1] }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
