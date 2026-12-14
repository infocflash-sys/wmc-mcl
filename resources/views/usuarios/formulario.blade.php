@extends('layouts.app')
@section('titulo', $usuario->exists ? 'Editar usuario' : 'Nuevo usuario')

@section('contenido')
    <h1>{{ $usuario->exists ? 'Editar usuario' : 'Nuevo usuario' }}</h1>
    <div class="tarjeta" style="max-width:560px">
        <form method="POST" action="{{ $usuario->exists ? route('usuarios.update', $usuario) : route('usuarios.store') }}">
            @csrf
            @if($usuario->exists) @method('PUT') @endif

            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $usuario->nombre) }}" required>
            @error('nombre')<div class="error-campo">{{ $message }}</div>@enderror

            <label for="email">Correo</label>
            <input type="email" id="email" name="email" value="{{ old('email', $usuario->email) }}" required>
            @error('email')<div class="error-campo">{{ $message }}</div>@enderror

            @unless($usuario->exists)
                <label for="clave">Clave inicial</label>
                <input type="password" id="clave" name="clave" minlength="10" required>
                <div class="ayuda">El usuario deberá cambiarla en su primer ingreso. Después se cambia con «Resetear clave» en el listado.</div>
                @error('clave')<div class="error-campo">{{ $message }}</div>@enderror
            @endunless

            <label>Roles</label>
            @foreach($roles as $rol)
                <label style="font-weight:400; margin:4px 0">
                    <input type="checkbox" name="roles[]" value="{{ $rol->id }}"
                        @checked(in_array($rol->id, old('roles', $rolesDelUsuario)))>
                    {{ $rol->nombre }} <span style="color:var(--suave)">— {{ $rol->descripcion }}</span>
                </label>
            @endforeach
            @error('roles')<div class="error-campo">{{ $message }}</div>@enderror

            <p>
                <button class="btn" type="submit">Guardar</button>
                <a class="btn secundario" href="{{ route('usuarios.index') }}">Cancelar</a>
            </p>
        </form>
    </div>
@endsection
