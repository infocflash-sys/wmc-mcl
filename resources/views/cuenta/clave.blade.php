{{-- Cambio de la clave propia (obligatorio si la clave es inicial o temporal). --}}
@extends('layouts.app')
@section('titulo', 'Cambiar clave')

@section('contenido')
    <h1>Cambiar mi clave</h1>
    @if($obligatorio)<div class="aviso atencion">Su clave es inicial o temporal: debe cambiarla para continuar.</div>@endif
    <form method="POST" class="tarjeta" style="max-width:460px" action="{{ route('cuenta.clave.guardar') }}">
        @csrf
        @include('componentes.campo', ['nombre' => 'clave_actual', 'etiqueta' => 'Clave actual', 'tipo' => 'password', 'requerido' => true])
        @include('componentes.campo', ['nombre' => 'clave_nueva', 'etiqueta' => 'Clave nueva', 'tipo' => 'password', 'requerido' => true, 'ayuda' => 'Mínimo 10 caracteres, distinta de la actual.', 'attrs' => 'minlength="10"'])
        @include('componentes.campo', ['nombre' => 'clave_nueva_confirmation', 'etiqueta' => 'Repetir clave nueva', 'tipo' => 'password', 'requerido' => true])
        <p style="margin-top:16px"><button class="btn" type="submit">Guardar clave</button></p>
    </form>
@endsection
