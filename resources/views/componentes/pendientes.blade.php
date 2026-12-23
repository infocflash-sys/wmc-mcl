{{-- Emergente de pendientes de produccion: se muestra al ingresar (usuarios internos con permiso de ventas) hasta tocar "Aceptar". Lista en config/pendientes_produccion.php. --}}
@php $p = config('pendientes_produccion'); @endphp
@if(! session('pendientes_aceptados') && ! auth()->user()->cliente_id && auth()->user()->tienePermiso('ventas.panel.ver'))
    <div class="pendientes-fondo" role="dialog" aria-modal="true" aria-labelledby="pendientes-titulo">
        <div class="pendientes">
            <h2 id="pendientes-titulo">Pendientes de producción</h2>
            <div class="sub">Funciones de la plataforma de referencia que todavía no están acá · revisado el {{ $p['revisado'] }}.</div>
            <div class="pendientes-fecha"><b>Última actualización de datos desde producción:</b> {{ $p['actualizacion']['ultima'] }}<br><span class="sub">{{ $p['actualizacion']['nota'] }} Copia más antigua: {{ $p['actualizacion']['copia_mas_antigua'] }}.</span></div>
            <ol>@foreach($p['items'] as $item)<li>{{ $item }}</li>@endforeach</ol>
            <form method="POST" action="{{ route('pendientes.aceptar') }}">@csrf<button class="boton">Aceptar</button></form>
        </div>
    </div>
@endif
