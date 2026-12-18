{{-- Mi cuenta: segundo factor de autenticacion (alta con QR, codigos de respaldo, baja si el rol no lo exige). --}}
@extends('layouts.app')
@section('titulo', 'Segundo factor')

@section('contenido')
    <h1>Segundo factor de autenticación</h1>
    @if($obligatorio && ! $activo)<div class="aviso atencion">Su rol exige activar el segundo factor para continuar.</div>@endif

    @if($codigosNuevos)
        <div class="tarjeta" style="max-width:520px">
            <h2>Códigos de respaldo</h2>
            <p>Guárdelos en un lugar seguro: cada uno sirve <strong>una sola vez</strong> si pierde el teléfono y no se vuelven a mostrar.</p>
            <ul>@foreach($codigosNuevos as $c)<li><code>{{ $c }}</code></li>@endforeach</ul>
        </div>
    @endif

    @if(! $activo)
        <div class="tarjeta" style="max-width:520px">
            <p>1. Instale una aplicación autenticadora (Google Authenticator, Microsoft Authenticator, Authy).</p>
            <p>2. Escanee este código QR, o cargue la clave a mano:</p>
            <div>{!! $qr !!}</div>
            <p><code>{{ $secreto }}</code></p>
            <p>3. Escriba el código de 6 dígitos que muestra la aplicación:</p>
            <form method="POST" action="{{ route('cuenta.segundo_factor.activar') }}">
                @csrf
                <input type="text" name="codigo" inputmode="numeric" maxlength="10" required autocomplete="off">
                @error('codigo')<div class="error-campo">{{ $message }}</div>@enderror
                <p><button class="btn" type="submit">Activar</button></p>
            </form>
        </div>
    @else
        <div class="tarjeta" style="max-width:520px">
            <p>El segundo factor está <strong>activo</strong>. Códigos de respaldo disponibles: {{ $respaldo }}.</p>
            <form method="POST" action="{{ route('cuenta.segundo_factor.regenerar') }}">
                @csrf
                @include('componentes.campo', ['nombre' => 'clave_actual', 'etiqueta' => 'Clave actual', 'tipo' => 'password', 'requerido' => true])
                <p><button class="btn" type="submit">Generar códigos de respaldo nuevos</button></p>
            </form>
        </div>
        @unless($obligatorio)
            <div class="tarjeta" style="max-width:520px">
                <h2>Desactivar</h2>
                <form method="POST" action="{{ route('cuenta.segundo_factor.desactivar') }}">
                    @csrf
                    @include('componentes.campo', ['nombre' => 'clave_actual', 'etiqueta' => 'Clave actual', 'tipo' => 'password', 'requerido' => true])
                    @include('componentes.campo', ['nombre' => 'codigo', 'etiqueta' => 'Código de la aplicación', 'requerido' => true])
                    <p><button class="btn" type="submit">Desactivar segundo factor</button></p>
                </form>
            </div>
        @endunless
    @endif
@endsection
