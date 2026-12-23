{{-- VENTAS: filtros (rango de fechas, linea de negocio, cliente) y atajos de periodo. Es un formulario GET: la URL guarda el filtro y se puede compartir. --}}
@php
    $hoy = now();
    $guardar = array_filter(['linea' => $f['linea'] ?? null, 'cliente' => $f['cliente']]);
    $atajos = [
        'Este mes' => ['desde' => $hoy->copy()->startOfMonth()->toDateString(), 'hasta' => $hoy->copy()->endOfMonth()->toDateString()],
        'Mes anterior' => ['desde' => $hoy->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'hasta' => $hoy->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
        'Últimos 3 meses' => ['desde' => $hoy->copy()->subMonthsNoOverflow(2)->startOfMonth()->toDateString(), 'hasta' => $hoy->copy()->endOfMonth()->toDateString()],
        'Este año' => ['desde' => $hoy->format('Y') . '-01-01', 'hasta' => $hoy->format('Y') . '-12-31'],
        'Año anterior' => ['desde' => ($hoy->format('Y') - 1) . '-01-01', 'hasta' => ($hoy->format('Y') - 1) . '-12-31'],
        'Todo' => ['todo' => 1],
    ];
@endphp
<form method="GET" action="{{ $accion }}" class="tarjeta filtros-ventas">
    <div><label>Desde</label><input type="date" name="desde" value="{{ $f['desde'] }}"></div>
    <div><label>Hasta</label><input type="date" name="hasta" value="{{ $f['hasta'] }}"></div>
    @if($conLinea ?? false)
        <div><label>Línea de negocio</label><select name="linea"><option value="">Todas</option>@foreach($fuentes as $k => $fu)<option value="{{ $k }}" @selected($k === $f['linea'])>{{ $fu['etiqueta'] }}</option>@endforeach</select></div>
    @endif
    <div class="ancho"><label>Cliente</label><input type="search" name="cliente" value="{{ $f['cliente'] }}" placeholder="Buscar por nombre" maxlength="60"></div>
    <div><button class="boton">Ver</button></div>
    <div class="atajos">@foreach($atajos as $nombre => $rango)<a href="{{ $accion . '?' . http_build_query($rango + $guardar) }}">{{ $nombre }}</a>@endforeach</div>
</form>
