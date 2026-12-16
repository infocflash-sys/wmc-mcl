{{-- Ficha del booking: datos, guias, acciones de estado, correccion e historial. --}}
@extends('layouts.app')
@section('titulo', 'Booking #' . $booking->id)

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.bookings.index') }}">Bookings</a> / #{{ $booking->id }}</div>
    <div class="cabecera">
        <div>
            <h1>Booking #{{ $booking->id }} <span class="etiqueta {{ $booking->estado->codigo }}">{{ $booking->estado->nombre }}</span></h1>
            <div class="sub">{{ $booking->cliente->nombre }} · vuelo <a href="{{ route('aereo.vuelos.show', $booking->vuelo_id) }}">{{ $booking->vuelo->numero_vuelo }}</a> {{ $booking->vuelo->origen->codigo_iata }}→{{ $booking->vuelo->destino->codigo_iata }}</div>
        </div>
        <div class="acciones">
            @if($booking->admiteGuias() && auth()->user()->tienePermiso('aereo.bookings.modificar'))<a class="btn secundario" href="{{ route('aereo.bookings.edit', $booking->id) }}">Editar</a>@endif
            @if($booking->admiteGuias() && auth()->user()->tienePermiso('aereo.guias.crear'))<a class="btn" href="{{ route('aereo.guias.create', ['booking' => $booking->id]) }}">Agregar guía</a>@endif
            @if(auth()->user()->tienePermiso('aereo.screenings.ver'))<a class="btn secundario" href="{{ route('aereo.screenings.show', $booking->id) }}">Screening @if($booking->screening)({{ $booking->screening->estado->nombre }})@endif</a>@endif
            @if(auth()->user()->tienePermiso('aereo.pedidos_retiro.crear'))<a class="btn secundario" href="{{ route('aereo.pedidos_retiro.create', ['booking' => $booking->id]) }}">Pedir retiro</a>@endif
        </div>
    </div>

    @include('componentes.autoria', ['modelo' => $booking])
    @include('componentes.acciones', ['modelo' => $booking, 'ruta' => 'aereo.bookings.accion'])
    {{-- Herramientas de contingencia y trazabilidad, en una sola fila (solo a quien tiene el permiso) --}}
    <div class="acciones" style="margin-top:10px">
        @if(auth()->user()->tienePermiso('aereo.bookings.corregir') || auth()->user()->tienePermiso('aereo.bookings.forzar_estado'))
            <a class="btn secundario chico" href="{{ route('correcciones.show', ['booking', $booking->id]) }}">Corregir datos / estado…</a>
        @endif
        @if(auth()->user()->tienePermiso('administracion.auditoria.ver'))
            <a class="btn secundario chico" href="{{ route('auditoria.registro', ['aereo_bookings', $booking->id]) }}">Historial completo</a>
        @endif
    </div>

    <div class="grilla g-lateral" style="margin-top:16px">
        <div class="tarjeta tabla-wrap">
            <h2>Guías ({{ $guias->count() }})</h2>
            <table>
                <thead><tr><th>AWB</th><th>Piezas</th><th class="derecha">Bruto kg</th><th class="derecha">Cobrable kg</th><th>Estado</th></tr></thead>
                <tbody>
                @forelse($guias as $g)
                    <tr>
                        <td><a class="mono" href="{{ route('aereo.guias.show', $g->id) }}">{{ substr($g->awb_normalizado, 0, 3) }}-{{ substr($g->awb_normalizado, 3) }}</a>
                            @if($g->tiene_mercancia_peligrosa)<span class="etiqueta cancelado">DG</span>@endif @if($g->tiene_baterias_litio)<span class="etiqueta pendiente">litio</span>@endif</td>
                        <td>{{ $g->piezas_declaradas }}</td>
                        <td class="derecha">{{ number_format($g->peso_bruto_kg, 1, ',', '.') }}</td>
                        <td class="derecha">{{ number_format($g->peso_cobrable_kg, 1, ',', '.') }}</td>
                        <td><span class="etiqueta {{ $g->estado->codigo }}">{{ $g->estado->nombre }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="vacio">Sin guías todavía.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div>
            <div class="tarjeta">
                <h2>Datos</h2>
                <dl class="datos">
                    <dt>Tipo</dt><dd>{{ $booking->tipo->nombre }}</dd>
                    <dt>Recepción</dt><dd>{{ $booking->tipo->requiere_recepcion ? 'Obligatoria' : 'No requerida' }}</dd>
                    <dt>Referencia</dt><dd>{{ $booking->referencia ?: '—' }}</dd>
                    <dt>Observaciones</dt><dd>{{ $booking->observaciones ?: '—' }}</dd>
                </dl>
            </div>
            @include('componentes.historial', ['historial' => $historial])
        </div>
    </div>
@endsection
