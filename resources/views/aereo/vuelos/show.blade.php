{{-- Ficha del vuelo: datos, bookings, acciones de estado e historial. --}}
@extends('layouts.app')
@section('titulo', 'Vuelo ' . $vuelo->numero_vuelo)

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.vuelos.index') }}">Vuelos</a> / {{ $vuelo->numero_vuelo }}</div>
    <div class="cabecera">
        <div>
            <h1>{{ $vuelo->numero_vuelo }} · {{ $vuelo->origen->codigo_iata }} → {{ $vuelo->destino->codigo_iata }} <span class="etiqueta {{ $vuelo->estado->codigo }}">{{ $vuelo->estado->nombre }}</span></h1>
            <div class="sub">{{ $vuelo->aerolinea->nombre }}</div>
        </div>
        <div class="acciones">
            @if($vuelo->admiteBookings() && auth()->user()->tienePermiso('aereo.vuelos.modificar'))<a class="btn secundario" href="{{ route('aereo.vuelos.edit', $vuelo->id) }}">Editar</a>@endif
            @if($vuelo->admiteBookings() && auth()->user()->tienePermiso('aereo.bookings.crear'))<a class="btn secundario" href="{{ route('aereo.bookings.create', ['vuelo' => $vuelo->id]) }}">Nuevo booking</a>@endif
        </div>
    </div>

    @include('componentes.autoria', ['modelo' => $vuelo])
    @include('componentes.acciones', ['modelo' => $vuelo, 'ruta' => 'aereo.vuelos.accion'])

    @if($sinDespachar->isNotEmpty() && ! $vuelo->estaEn('cerrado') && ! $vuelo->estaEn('cancelado'))
        <div class="aviso atencion" style="margin-top:16px">
            Para cerrar el vuelo faltan despachar o cancelar <strong>{{ $sinDespachar->count() }}</strong> guía(s):
            @foreach($sinDespachar->take(8) as $g)<a href="{{ route('aereo.guias.show', $g->id) }}">{{ $g->awb_normalizado }}</a>@if(! $loop->last), @endif @endforeach
            @if($sinDespachar->count() > 8) …@endif
        </div>
    @endif

    <div class="grilla g-lateral" style="margin-top:16px">
        <div>
            <div class="tarjeta tabla-wrap">
                <h2>Bookings del vuelo ({{ $bookings->count() }})</h2>
                <table>
                    <thead><tr><th>#</th><th>Cliente</th><th>Tipo</th><th>Referencia</th><th>Guías</th><th>Estado</th></tr></thead>
                    <tbody>
                    @forelse($bookings as $b)
                        <tr>
                            <td><a href="{{ route('aereo.bookings.show', $b->id) }}">#{{ $b->id }}</a></td>
                            <td>{{ $b->cliente->nombre }}</td><td>{{ $b->tipo->nombre }}</td><td>{{ $b->referencia ?: '—' }}</td>
                            <td>{{ $b->guias_count }}</td>
                            <td><span class="etiqueta {{ $b->estado->codigo }}">{{ $b->estado->nombre }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="vacio">Todavía no hay bookings en este vuelo.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div>
            <div class="tarjeta">
                <h2>Datos</h2>
                <dl class="datos">
                    <dt>Salida</dt><dd>{{ $vuelo->salidaLocal()->format('d/m/Y H:i') }} <span class="suave">({{ $vuelo->origen->zona_horaria }})</span></dd>
                    <dt>Salida UTC</dt><dd class="suave">{{ $vuelo->salida_programada->format('d/m/Y H:i') }}</dd>
                    <dt>Corte docs.</dt><dd>@if($vuelo->corte_documentos){{ $vuelo->corteLocal()->format('d/m/Y H:i') }}@if($vuelo->corteVencido()) <span class="etiqueta cancelado">vencido</span>@endif @else — @endif</dd>
                    <dt>Compartido</dt><dd>{{ $vuelo->compartido ? 'Sí' : 'No' }}</dd>
                </dl>
            </div>
            @include('correcciones._enlace', ['entidad' => 'vuelo', 'id' => $vuelo->id])
            @include('componentes.historial', ['historial' => $historial])
        </div>
    </div>
@endsection
