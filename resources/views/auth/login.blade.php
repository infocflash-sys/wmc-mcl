@extends('layouts.app')
@section('titulo', 'Ingresar')

@section('contenido')
    <div class="tarjeta" style="max-width:380px; margin:60px auto;">
        <h1>Ingresar a WMS MCL</h1>
        <form method="POST" action="{{ route('login.ingresar') }}">
            @csrf
            <label for="email">Correo</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email')<div class="error-campo">{{ $message }}</div>@enderror

            <label for="clave">Clave</label>
            <input type="password" id="clave" name="clave" required>

            <label style="font-weight:400"><input type="checkbox" name="recordarme" value="1"> Recordarme en este equipo</label>
            <p><button class="btn" type="submit">Ingresar</button></p>
            <p><a href="{{ route('clave.olvide') }}">Olvidé mi clave</a></p>
        </form>
    </div>
@endsection
