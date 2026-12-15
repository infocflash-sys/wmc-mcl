{{-- Pedido de recuperacion de clave (la respuesta es identica exista o no el correo). --}}
@extends('layouts.app')
@section('titulo', 'Recuperar clave')

@section('contenido')
    <div class="tarjeta" style="max-width:380px; margin:60px auto;">
        <h1>Recuperar clave</h1>
        <p class="suave">Ingrese su correo y le enviaremos un enlace para elegir una clave nueva.</p>
        <form method="POST" action="{{ route('clave.enviar') }}">
            @csrf
            @include('componentes.anti_bots')
            <label for="email">Correo</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email')<div class="error-campo">{{ $message }}</div>@enderror
            <p><button class="btn" type="submit">Enviar enlace</button> <a href="{{ route('login') }}">Volver</a></p>
        </form>
    </div>
@endsection
