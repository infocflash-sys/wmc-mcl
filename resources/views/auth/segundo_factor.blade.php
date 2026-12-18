{{-- Segundo paso del ingreso: codigo de 6 digitos de la aplicacion autenticadora o codigo de respaldo. --}}
@extends('layouts.app')
@section('titulo', 'Verificación en dos pasos')

@section('contenido')
    <div class="tarjeta" style="max-width:380px; margin:60px auto;">
        <h1>Verificación en dos pasos</h1>
        <p>Ingrese el código de 6 dígitos de su aplicación autenticadora, o un código de respaldo.</p>
        <form method="POST" action="{{ route('login.segundo_factor.verificar') }}" autocomplete="off">
            @csrf
            @include('componentes.anti_bots')
            <label for="codigo">Código</label>
            <input type="text" id="codigo" name="codigo" inputmode="text" maxlength="20" required autofocus autocomplete="one-time-code">
            @error('codigo')<div class="error-campo">{{ $message }}</div>@enderror
            <p><button class="btn" type="submit">Verificar</button> <a href="{{ route('login') }}">Cancelar</a></p>
        </form>
    </div>
@endsection
