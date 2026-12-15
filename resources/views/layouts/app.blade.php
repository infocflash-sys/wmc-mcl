<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Panel') · WMS MCL</title>
    {{-- Tipografias propias (Inter y Manrope, licencia OFL) servidas desde /fonts: sin pedidos a terceros. --}}
    <link rel="preload" href="{{ asset('fonts/inter-vf-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/manrope-vf-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/wms.css') }}">
</head>
<body>
{{-- Fondo: foto HD de carga aerea (USAF, dominio publico), desenfocada y cubierta por una capa clara para no restar legibilidad. --}}
<div class="fondo-imagen" aria-hidden="true"></div>
@php
    /* Menu: cada entrada aparece solo si el usuario tiene el permiso de verla. [ruta base, etiqueta, permiso, icono] */
    $grupos = [
        'Carga aérea' => [['aereo.vuelos', 'Vuelos', 'aereo.vuelos.ver', 'avion'], ['aereo.bookings', 'Bookings', 'aereo.bookings.ver', 'booking'], ['aereo.guias', 'Guías (AWB)', 'aereo.guias.ver', 'guia'], ['aereo.recepciones', 'Recepciones', 'aereo.recepciones.ver', 'recepcion']],
        'Maestros' => [['clientes', 'Clientes', 'maestros.clientes.ver', 'clientes'], ['aerolineas', 'Aerolíneas', 'maestros.aerolineas.ver', 'aerolineas'], ['aeropuertos', 'Aeropuertos', 'maestros.aeropuertos.ver', 'aeropuertos']],
        'Configuración' => [['parametros', 'Parámetros', 'administracion.parametros.ver', 'parametros'], ['numeraciones', 'Numeraciones', 'administracion.numeraciones.ver', 'numeraciones'], ['tipos_booking', 'Tipos de booking', 'aereo.tipos_booking.ver', 'tipos'], ['tipos_carga', 'Tipos de carga', 'aereo.tipos_carga.ver', 'tipos']],
        'Administración' => [['usuarios', 'Usuarios', 'administracion.usuarios.ver', 'usuarios'], ['roles', 'Roles', 'administracion.roles.ver', 'roles'], ['estados', 'Estados', 'administracion.estados.ver', 'estados'], ['puntos_no_retorno', 'Puntos de no retorno', 'administracion.puntos_no_retorno.ver', 'candado'], ['auditoria', 'Auditoría', 'administracion.auditoria.ver', 'auditoria']],
    ];
@endphp
@auth
<div class="app">
    <aside class="menu">
        <div class="logo">WMS MCL<small>Plataforma de carga</small></div>
        @if(auth()->user()->cliente_id)<div class="empresa"><small>Portal de cliente</small>{{ auth()->user()->cliente->nombre }}</div>@endif
        <a href="{{ route('panel') }}" class="{{ request()->routeIs('panel') ? 'activo' : '' }}">@include('componentes.icono', ['n' => 'panel'])<span>Panel</span></a>
        @foreach($grupos as $titulo => $entradas)
            @php $visibles = collect($entradas)->filter(fn ($e) => auth()->user()->tienePermiso($e[2])); @endphp
            @if($visibles->isNotEmpty())
                <div class="grupo">{{ $titulo }}</div>
                @foreach($visibles as [$ruta, $etiqueta, $permiso, $icono])
                    <a href="{{ route($ruta . '.index') }}" class="{{ request()->routeIs($ruta . '.*') ? 'activo' : '' }}">@include('componentes.icono', ['n' => $icono])<span>{{ $etiqueta }}</span></a>
                @endforeach
            @endif
        @endforeach
        <div class="pie">
            <div class="usuario">{{ auth()->user()->nombre }}</div>
            <a href="{{ route('cuenta.clave') }}" class="enlace-pie">Cambiar mi clave</a>
            <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit">@include('componentes.icono', ['n' => 'salir']) Salir</button></form>
        </div>
    </aside>
    <div class="contenido">
        <main>
@else
    <main class="centrado">
@endauth
            @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
            @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
            @if($errors->any() && ! View::hasSection('sin_resumen_errores'))
                <div class="aviso error">Revise los datos: {{ $errors->first() }}@if($errors->count() > 1) (y {{ $errors->count() - 1 }} más)@endif</div>
            @endif
            @yield('contenido')
        </main>
@auth
    </div>
</div>
@endauth
<script src="{{ asset('js/wms.js') }}" defer></script>
</body>
</html>
