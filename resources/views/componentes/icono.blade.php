{{--
  Iconos propios (SVG en linea, trazo de 1,8 px sobre rejilla de 24): sin librerias ni licencias de terceros.
  Uso: @include('componentes.icono', ['n' => 'avion'])   -> hereda el color del texto (currentColor).
  Para agregar uno: sumar su clave y su dibujo en el arreglo.
--}}
@php
    $dibujos = [
        'panel' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'avion' => '<path d="M21 3 3 10.5l7 3 3 7.5z"/><path d="M10 13.5 21 3"/>',
        'booking' => '<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M4 10h16M8 3v4M16 3v4M9 15l2 2 4-4"/>',
        'guia' => '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6M10 17h6"/>',
        'recepcion' => '<path d="M3 13l3-8h12l3 8v6H3z"/><path d="M3 13h5l1 3h6l1-3h5"/>',
        'bulto' => '<path d="M3 7l9-4 9 4v10l-9 4-9-4z"/><path d="M3 7l9 4 9-4M12 11v10"/>',
        'clientes' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><circle cx="17.5" cy="9" r="2.5"/><path d="M17 14c2.9 0 4.5 2 4.5 5"/>',
        'aerolineas' => '<path d="M3 20h18M5 20V9l7-5 7 5v11M9 20v-6h6v6"/>',
        'aeropuertos' => '<path d="M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'parametros' => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
        'numeraciones' => '<path d="M5 9h15M4 15h15M10 4 8 20M16 4l-2 16"/>',
        'tipos' => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.3"/>',
        'usuarios' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>',
        'roles' => '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'estados' => '<circle cx="5" cy="6" r="2.5"/><circle cx="19" cy="6" r="2.5"/><circle cx="12" cy="18" r="2.5"/><path d="M7.5 6h9M6 8.2l5 7.6M18 8.2l-5 7.6"/>',
        'camion' => '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
        'candado' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'auditoria' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'alerta' => '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18v.5"/>',
        'rayo' => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
        'persona' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>',
        'llave' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3M14 9l2 2"/>',
        'lupa' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
        'salir' => '<path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/>',
    ];
@endphp
<svg class="ico" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $dibujos[$n] ?? '' !!}</svg>
