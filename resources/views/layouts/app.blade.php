{{-- Plantilla base de todas las pantallas: fondo, menu lateral por permisos, barra superior (buscador y menu de usuario), avisos y scripts. --}}
<!doctype html>
<html lang="{{ app()->getLocale() }}">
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
        'Almacén' => [['almacen.recibos', 'Recibos de almacén', 'almacen.recibos.ver', 'recepcion'], ['almacen.despachos', 'Despachos en contenedor', 'almacen.despachos.ver', 'camion'], ['almacen.documentos', 'Checklist documental', 'almacen.documentos.ver', 'documento'], ['almacen.alertas', 'Alertas de almacenaje', 'almacen.alertas.ver', 'candado'], ['almacen.servicios', 'Servicios de bodega', 'almacen.servicios.ver', 'camion'], ['almacen.tarifas', 'Tarifario de almacén', 'almacen.tarifas.ver', 'documento'], ['almacen.cargos', 'Cargos de almacén', 'almacen.cargos.ver', 'documento'], ['almacen.liquidaciones', 'Liquidaciones de almacén', 'almacen.liquidaciones.ver', 'documento']],
        'Transporte' => [['transporte.programa', 'Programa de camiones', 'transporte.programa.ver', 'camion'],['transporte.cola', 'Cola de choferes', 'transporte.cola.ver', 'camion'], ['transporte.llegadas', 'Llegadas de camiones', 'transporte.llegadas.ver', 'camion'], ['transporte.facturas', 'Facturas de proveedores', 'transporte.facturas.ver', 'documento'], ['transporte.tarifas', 'Proveedores y tarifas', 'transporte.tarifas.ver', 'documento'], ['transporte.costos', 'Costo estimado', 'transporte.tarifas.ver', 'documento'], ['transporte.kpi', 'KPI de transporte', 'transporte.kpi.ver', 'documento']],
        'Avianca / Tampa' => [['avianca.vuelos', 'Vuelos de handling', 'avianca.operacion.ver', 'avion'], ['avianca.liquidaciones', 'Liquidaciones', 'avianca.liquidaciones.ver', 'booking'], ['avianca.tarifas', 'Tarifas de handling', 'avianca.tarifas.ver', 'booking']],
        'Cuenta corriente' => [['ventas', 'Panel de ventas', 'ventas.panel.ver', 'auditoria'], ['cuenta_corriente', 'Cuenta corriente', 'cuenta_corriente.ver', 'booking'], ['alertas_saldo', 'Alertas de saldo', 'cuenta_corriente.alertas.ver', 'candado']],
        'KPI y costos' => [['kpi', 'Tableros KPI', 'kpi.tableros.ver', 'auditoria']],
        'Mi carga' => [['portal', 'Mi carga', 'portal.bookings.crear', 'booking']],
        'Carga aérea' => [['aereo.vuelos', 'Vuelos', 'aereo.vuelos.ver', 'avion'], ['aereo.bookings', 'Bookings', 'aereo.bookings.ver', 'booking'], ['aereo.guias', 'Guías (AWB)', 'aereo.guias.ver', 'guia'],['aereo.tablero', 'Tablero de bodega', 'aereo.guias.ver', 'recepcion'], ['aereo.recepciones', 'Recepciones', 'aereo.recepciones.ver', 'recepcion'], ['aereo.holds', 'Holds', 'aereo.holds.ver', 'candado'], ['aereo.retiros', 'Retiros', 'aereo.retiros.ver', 'camion'], ['aereo.manifiestos', 'Manifiestos', 'aereo.manifiestos.ver', 'booking'], ['aereo.splits', 'Splits', 'aereo.splits.ver', 'recepcion'], ['aereo.pedidos_retiro', 'Pedidos de retiro', 'aereo.pedidos_retiro.ver', 'camion'], ['aereo.tarifario', 'Tarifario', 'aereo.tarifario.ver', 'booking'], ['aereo.cargos', 'Cargos', 'aereo.cargos.ver', 'booking'], ['aereo.liquidaciones', 'Liquidaciones aéreas', 'aereo.liquidaciones.ver', 'documento'], ['aereo.ulds', 'ULD', 'aereo.ulds.ver', 'recepcion'], ['aereo.uld_devoluciones', 'Devolución de ULD', 'aereo.uld_devoluciones.ver', 'camion'], ['aereo.k9', 'Servicio K9', 'aereo.k9.ver', 'candado'], ['aereo.screening_correos', 'Correos de screening', 'aereo.screening_correos.ver', 'candado'], ['aereo.ordenes_entrega', 'Órdenes de entrega', 'aereo.ordenes_entrega.ver', 'camion']],
        'Maestros' => [['clientes', 'Clientes', 'maestros.clientes.ver', 'clientes'], ['aerolineas', 'Aerolíneas', 'maestros.aerolineas.ver', 'aerolineas'], ['aeropuertos', 'Aeropuertos', 'maestros.aeropuertos.ver', 'aeropuertos']],
        'Configuración' => [['parametros', 'Parámetros', 'administracion.parametros.ver', 'parametros'], ['numeraciones', 'Numeraciones', 'administracion.numeraciones.ver', 'numeraciones'], ['tipos_booking', 'Tipos de booking', 'aereo.tipos_booking.ver', 'tipos'], ['tipos_carga', 'Tipos de carga', 'aereo.tipos_carga.ver', 'tipos']],
        'Administración' => [['administracion.integraciones', 'Cola de integraciones', 'administracion.integraciones.ver', 'estados'], ['usuarios', 'Usuarios', 'administracion.usuarios.ver', 'usuarios'], ['roles', 'Roles', 'administracion.roles.ver', 'roles'], ['estados', 'Estados', 'administracion.estados.ver', 'estados'], ['puntos_no_retorno', 'Puntos de no retorno', 'administracion.puntos_no_retorno.ver', 'candado'], ['auditoria', 'Auditoría', 'administracion.auditoria.ver', 'auditoria']],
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
                {{-- Grupo desplegable (sin JavaScript): abierto solo el que contiene la pantalla actual. --}}
                @php $abierto = $visibles->contains(fn ($e) => request()->routeIs($e[0] . '.*')); @endphp
                <details class="grupo-menu" @if($abierto) open @endif>
                    <summary class="grupo">{{ $titulo }}</summary>
                    @foreach($visibles as [$ruta, $etiqueta, $permiso, $icono])
                        <a href="{{ route($ruta . '.index') }}" class="{{ request()->routeIs($ruta . '.*') && ! ($ruta === 'cuenta_corriente' && request()->routeIs('alertas_saldo.*')) ? 'activo' : '' }}">@include('componentes.icono', ['n' => $icono])<span>{{ $etiqueta }}</span></a>
                    @endforeach
                </details>
            @endif
        @endforeach
    </aside>
    <div class="contenido">
        {{-- Barra superior: menu del usuario conectado (sin JavaScript: es un <details>; menu-usuario.js solo lo cierra al hacer clic afuera). --}}
        <header class="barra-sup">
            {{-- Navegacion: ocultar/mostrar el menu lateral (amplia la vista; se recuerda) y volver a la pantalla anterior. Funcionan con js/navegacion.js; sin JS "Volver" es un enlace comun. --}}
            <div class="nav-rapida"><button type="button" id="alternar-menu" class="btn-nav" aria-label="Ocultar o mostrar el menú lateral" title="Ocultar / mostrar menú">☰</button><a href="{{ url()->previous(route('panel')) }}" class="btn-nav" data-volver data-sin-espera>← Volver</a></div>
            @php $yo = auth()->user(); $misRoles = $yo->roles()->wherePivot('estado_id', \App\Nucleo\Estados\Estado::idDe('asignacion', 'activo'))->pluck('roles.nombre')->implode(', '); @endphp
            {{-- Buscador del menu: filtra, por coincidencia de caracteres, solo lo que el usuario tiene permiso de ver. Funciona con buscador-menu.js; sin JS el menu lateral sigue ahi. --}}
            @php
                $palabras = [
                    'ventas' => 'ventas facturado facturacion ingresos clientes ceo gerencia resumen',
                    'aereo.vuelos' => 'vuelo vuelos aviones salida corte', 'aereo.bookings' => 'booking reserva reservas', 'aereo.guias' => 'guia guias awb mawb hawb',
                    'aereo.recepciones' => 'recepcion bultos piezas carga fisica', 'aereo.holds' => 'hold holds retencion retenida cbp aduana foto', 'aereo.retiros' => 'retiro retiros pu pickup orden camion transporte wfs latam', 'aereo.manifiestos' => 'manifiesto manifiestos bolsas excel', 'aereo.splits' => 'split splits escaneo bolsas control', 'aereo.pedidos_retiro' => 'pedido pedidos retiro ultimo dia libre almacenaje', 'aereo.ordenes_entrega' => 'orden entrega do camion seguimiento aerolinea', 'aereo.k9' => 'k9 perros screening proveedor franjas', 'aereo.uld_devoluciones' => 'devolucion uld aerolinea comprobante', 'aereo.ulds' => 'uld ulds armado pallet contenedor build up', 'aereo.cargos' => 'cargos liquidacion pendiente facturar', 'almacen.documentos' => 'checklist documentos factura packing 7512 certificado origen', 'almacen.despachos' => 'despacho contenedor booking naviera gate out', 'almacen.recibos' => 'recibo almacen wr bodega po contenedor sodimac', 'aereo.tarifario' => 'tarifario tarifa precio handling screening cliente cobro', 'clientes' => 'cliente empresas contactos direcciones', 'aerolineas' => 'aerolinea prefijo iata',
                    'aeropuertos' => 'aeropuerto iata zona horaria', 'parametros' => 'configuracion ajustes limites', 'numeraciones' => 'numeros correlativos facturas recibos',
                    'tipos_booking' => 'tipo booking catalogo', 'tipos_carga' => 'tipo carga catalogo bup loose', 'usuarios' => 'usuario cuentas claves accesos',
                    'roles' => 'rol permisos privilegios', 'estados' => 'estado circuito transiciones flujo', 'puntos_no_retorno' => 'correccion bloqueo corregir limite',
                    'auditoria' => 'bitacora historial movimientos registro log',
                ];
                $buscables = [['Panel', 'Inicio', route('panel'), 'panel', 'inicio tablero indicadores graficos']];
                foreach ($grupos as $tituloGrupo => $entradasGrupo) {
                    foreach ($entradasGrupo as [$rutaB, $etiquetaB, $permisoB, $iconoB]) {
                        if ($yo->tienePermiso($permisoB)) { $buscables[] = [$etiquetaB, $tituloGrupo, route($rutaB . '.index'), $iconoB, $palabras[$rutaB] ?? '']; }
                    }
                }
                $buscables[] = ['Cambiar mi clave', 'Mi cuenta', route('cuenta.clave'), 'llave', 'password contrasena seguridad'];
            @endphp
            <div class="buscador" id="buscador-menu" role="search">
                <label class="solo-lectores" for="q-menu">Buscar en el menú</label>
                <span class="lupa">@include('componentes.icono', ['n' => 'lupa'])</span>
                <input id="q-menu" type="search" placeholder="Buscar en el menú…" autocomplete="off" spellcheck="false" role="combobox" aria-expanded="false" aria-controls="res-menu" aria-autocomplete="list">
                <kbd class="atajo" aria-hidden="true">/</kbd>
                <ul class="resultados" id="res-menu" role="listbox" hidden></ul>
                <ul class="datos-buscador" hidden>
                    @foreach($buscables as [$bEtiqueta, $bGrupo, $bUrl, $bIcono, $bPalabras])
                        <li data-etiqueta="{{ $bEtiqueta }}" data-grupo="{{ $bGrupo }}" data-palabras="{{ $bPalabras }}"><a href="{{ $bUrl }}">@include('componentes.icono', ['n' => $bIcono])</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="zona-usuario">@include('componentes.banderas')
            <details class="usuario-menu">
                <summary aria-label="Menú del usuario">
                    <span class="avatar">@include('componentes.icono', ['n' => 'persona'])</span>
                    <span class="nombre">{{ $yo->nombre }}</span>
                    <svg class="flecha" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </summary>
                <div class="panel-usuario">
                    <div class="quien">
                        <strong>{{ $yo->nombre }}</strong>
                        <span class="suave">{{ $yo->email }}</span>
                        @if($yo->cliente_id)<span class="etiqueta en_proceso" style="align-self:flex-start; margin-top:4px">{{ $yo->cliente->nombre }}</span>@endif
                        <small class="suave">{{ $misRoles ?: 'Sin roles' }}</small>
                    </div>
                    <a href="{{ route('cuenta.clave') }}">@include('componentes.icono', ['n' => 'llave'])<span>Cambiar mi clave</span></a>
                    <a href="{{ route('cuenta.segundo_factor') }}">@include('componentes.icono', ['n' => 'llave'])<span>Segundo factor</span></a>
                    <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit" class="salir">@include('componentes.icono', ['n' => 'salir'])<span>Cerrar sesión</span></button></form>
                </div>
            </details>
            </div>
        </header>
        <main>
@else
    <div class="banderas-fijas">@include('componentes.banderas')</div>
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
<script src="{{ asset('js/formularios.js') }}" defer></script>
<script src="{{ asset('js/espera.js') }}" defer></script>
<script src="{{ asset('js/navegacion.js') }}" defer></script>
<script src="{{ asset('js/menu-usuario.js') }}" defer></script>
<script src="{{ asset('js/buscador-menu.js') }}" defer></script>
</body>
</html>
