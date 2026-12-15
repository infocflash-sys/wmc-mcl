{{-- Listado de usuarios con su cliente (si son externos), estado, y acciones de editar, cambiar estado y resetear clave. --}}
@extends('layouts.app')
@section('titulo', 'Usuarios')

@section('contenido')
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h1>Usuarios</h1>
        @if(auth()->user()->tienePermiso('administracion.usuarios.crear'))
            <a class="btn" href="{{ route('usuarios.create') }}">Nuevo usuario</a>
        @endif
    </div>

    @if($errors->any())<div class="aviso error">{{ $errors->first() }}</div>@endif

    <div class="tarjeta">
        <table>
            <thead><tr><th>Nombre</th><th>Correo</th><th>Cliente</th><th>Estado</th><th>Último acceso</th><th>Acciones</th></tr></thead>
            <tbody>
            @foreach($usuarios as $u)
                <tr>
                    <td>{{ $u->nombre }}</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->cliente_id ? $u->cliente->nombre : 'Interno' }}</td>
                    <td><span class="etiqueta {{ $u->estado->codigo }}">{{ $u->estado->nombre }}</span></td>
                    <td>{{ $u->ultimo_acceso_en?->format('d/m/Y H:i') ?? '—' }}</td>
                    <td>
                        @if(auth()->user()->tienePermiso('administracion.usuarios.modificar'))
                            <a href="{{ route('usuarios.edit', $u) }}">Editar</a>
                        @endif
                        @if(auth()->user()->tienePermiso('administracion.usuarios.resetear_clave'))
                            <form method="POST" action="{{ route('usuarios.resetear_clave', $u) }}" style="display:flex; gap:6px; margin-top:6px;">
                                @csrf
                                <input type="text" name="motivo" placeholder="Motivo del reseteo" required>
                                <button class="btn secundario" type="submit">Resetear clave</button>
                            </form>
                        @endif
                        {{-- No hay boton "eliminar": solo se cambia el estado, indicando el motivo. --}}
                        @if(auth()->user()->tienePermiso('administracion.usuarios.cambiar_estado'))
                            <form method="POST" action="{{ route('usuarios.estado', $u) }}" style="display:flex; gap:6px; margin-top:6px;">
                                @csrf
                                <select name="estado" style="width:auto">
                                    @foreach(['activo' => 'Activo', 'inactivo' => 'Inactivo', 'bloqueado' => 'Bloqueado'] as $codigo => $nombre)
                                        <option value="{{ $codigo }}" @selected($u->estado->codigo === $codigo)>{{ $nombre }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="motivo" placeholder="Motivo (obligatorio)" required>
                                <button class="btn secundario" type="submit">Cambiar</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        {{ $usuarios->links() }}
    </div>
@endsection
