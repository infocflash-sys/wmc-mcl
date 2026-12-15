{{-- Pantalla de acceso: correo y clave, trampa anti-robots, token de tiempo y captcha tras varios fallos. --}}
@extends('layouts.app')
@section('titulo', 'Ingresar')

@section('contenido')
    <div class="tarjeta" style="max-width:380px; margin:60px auto;">
        <h1>Ingresar a WMS MCL</h1>
        <form method="POST" action="{{ route('login.ingresar') }}" autocomplete="on">
            @csrf
            @include('componentes.anti_bots')
            <label for="email">Correo</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email')<div class="error-campo">{{ $message }}</div>@enderror

            <label for="clave">Clave</label>
            <input type="password" id="clave" name="clave" required autocomplete="current-password">

            @if($captcha)
                <label for="captcha">Verificación: escriba los 5 números de la imagen</label>
                <img src="{{ route('captcha') }}?v={{ now()->timestamp }}" width="230" height="76" alt="Código de verificación" style="border:1px solid var(--linea); border-radius:7px">
                <input type="text" id="captcha" name="captcha" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" autocomplete="off" required>
                @error('captcha')<div class="error-campo">{{ $message }}</div>@enderror
            @endif

            <label style="font-weight:400"><input type="checkbox" name="recordarme" value="1"> Recordarme en este equipo</label>
            <p><button class="btn" type="submit">Ingresar</button></p>
            <p><a href="{{ route('clave.olvide') }}">Olvidé mi clave</a></p>
        </form>
    </div>
@endsection
