<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Panel') · WMS MCL</title>
    <link rel="stylesheet" href="{{ asset('css/wms.css') }}">
</head>
<body>
{{-- Fondo: foto HD de carga aerea (NASA/KSC, dominio publico), desenfocada y cubierta por una capa clara para no restar legibilidad. --}}
<div class="fondo-imagen" aria-hidden="true"></div>
@php
    /* Menu: cada entrada aparece solo si el usuario tiene el permiso de verla. [ruta base, etiqueta, permiso] */
    $grupos = [
        'Carga aérea' => [['aereo.vuelos', 'Vuelos', 'aereo.vuelos.ver'], ['aereo.bookings', 'Bookings', 'aereo.bookings.ver'], ['aereo.guias', 'Guías (AWB)', 'aereo.guias.ver'], ['aereo.recepciones', 'Recepciones', 'aereo.recepciones.ver']],
        'Maestros' => [['clientes', 'Clientes', 'maestros.clientes.ver'], ['aerolineas', 'Aerolíneas', 'maestros.aerolineas.ver'], ['aeropuertos', 'Aeropuertos', 'maestros.aeropuertos.ver']],
        'Configuración' => [['parametros', 'Parámetros', 'administracion.parametros.ver'], ['numeraciones', 'Numeraciones', 'administracion.numeraciones.ver'], ['tipos_booking', 'Tipos de booking', 'aereo.tipos_booking.ver'], ['tipos_carga', 'Tipos de carga', 'aereo.tipos_carga.ver']],
        'Administración' => [['usuarios', 'Usuarios', 'administracion.usuarios.ver'], ['roles', 'Roles', 'administracion.roles.ver'], ['estados', 'Estados', 'administracion.estados.ver'], ['puntos_no_retorno', 'Puntos de no retorno', 'administracion.puntos_no_retorno.ver'], ['auditoria', 'Auditoría', 'administracion.auditoria.ver']],
    ];
@endphp
@auth
<div class="app">
    <aside class="menu">
        <div class="logo">WMS MCL<small>Plataforma de carga</small></div>
        <a href="{{ route('panel') }}" class="{{ request()->routeIs('panel') ? 'activo' : '' }}">Panel</a>
        @foreach($grupos as $titulo => $entradas)
            @php $visibles = collect($entradas)->filter(fn ($e) => auth()->user()->tienePermiso($e[2])); @endphp
            @if($visibles->isNotEmpty())
                <div class="grupo">{{ $titulo }}</div>
                @foreach($visibles as [$ruta, $etiqueta])
                    <a href="{{ route($ruta . '.index') }}" class="{{ request()->routeIs($ruta . '.*') ? 'activo' : '' }}">{{ $etiqueta }}</a>
                @endforeach
            @endif
        @endforeach
        <div class="pie">
            {{ auth()->user()->nombre }}
            <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit">Salir</button></form>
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
