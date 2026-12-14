@extends('layouts.app')
@section('titulo', 'Roles')

@section('contenido')
    <h1>Roles y permisos</h1>
    @foreach($roles as $rol)
        <div class="tarjeta">
            <strong>{{ $rol->nombre }}</strong>
            <span class="etiqueta {{ $rol->estado->codigo }}">{{ $rol->estado->nombre }}</span>
            <div style="color:var(--suave)">{{ $rol->descripcion }}</div>
            <p style="margin-bottom:0">
                @forelse($rol->permisos as $permiso)
                    <code>{{ $permiso->codigo }}</code>
                @empty
                    <em style="color:var(--suave)">Sin permisos asignados todavía.</em>
                @endforelse
            </p>
        </div>
    @endforeach
@endsection
