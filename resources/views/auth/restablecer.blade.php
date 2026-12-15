{{-- Eleccion de la clave nueva con el enlace recibido por correo. --}}
@extends('layouts.app')
@section('titulo', 'Nueva clave')

@section('contenido')
    <div class="tarjeta" style="max-width:380px; margin:60px auto;">
        <h1>Elegir clave nueva</h1>
        <form method="POST" action="{{ route('clave.restablecer.guardar', $token) }}">
            @csrf
            @include('componentes.campo', ['nombre' => 'clave_nueva', 'etiqueta' => 'Clave nueva', 'tipo' => 'password', 'requerido' => true, 'ayuda' => 'Mínimo 10 caracteres.', 'attrs' => 'minlength="10"'])
            @include('componentes.campo', ['nombre' => 'clave_nueva_confirmation', 'etiqueta' => 'Repetir clave', 'tipo' => 'password', 'requerido' => true])
            <p style="margin-top:16px"><button class="btn" type="submit">Guardar clave</button></p>
        </form>
    </div>
@endsection
