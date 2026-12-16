{{-- Ficha de un pedido de retiro: datos, documentos con versiones, orden PU asociada, acciones e historial. --}}
@extends('layouts.app')
@php $usuario = auth()->user(); @endphp
@section('titulo', 'Pedido de retiro #' . $p->id)

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.pedidos_retiro.index') }}">Pedidos de retiro</a> / #{{ $p->id }}</div>
    <div class="cabecera">
        <div>
            <h1>Pedido de retiro #{{ $p->id }} <span class="etiqueta {{ $p->estado->codigo }}">{{ $p->estado->nombre }}</span></h1>
            <div class="sub">{{ $p->booking->cliente->nombre }} · <a href="{{ route('aereo.bookings.show', $p->booking_id) }}">booking #{{ $p->booking_id }}</a> · retirar en {{ $p->ubicacion_retiro ?: $p->aerolinea_texto ?: '—' }}</div>
        </div>
        @if($p->esEditable() && $usuario->tienePermiso('aereo.pedidos_retiro.modificar'))<div><a class="btn secundario" href="{{ route('aereo.pedidos_retiro.edit', $p->id) }}">Editar</a></div>@endif
    </div>
    @include('componentes.autoria', ['modelo' => $p])
    @include('componentes.acciones', ['modelo' => $p, 'ruta' => 'aereo.pedidos_retiro.accion'])

    <div class="grilla g-lateral" style="margin-top:16px">
        <div>
            <div class="tarjeta tabla-wrap">
                <h2>Documentos</h2>
                <table>
                    <thead><tr><th>Versión</th><th>Archivo</th><th>Estado</th></tr></thead>
                    <tbody>@forelse($p->documentos as $d)<tr class="{{ $d->estado->codigo === 'reemplazado' ? 'anulado' : '' }}"><td>v{{ $d->version }}</td><td><a href="{{ route('documentos.descargar', $d->id) }}">{{ $d->nombre_original }}</a></td><td><span class="etiqueta {{ $d->estado->codigo }}">{{ $d->estado->nombre }}</span></td></tr>@empty<tr><td colspan="3" class="vacio">Sin documentos.</td></tr>@endforelse</tbody>
                </table>
            </div>
            @if($p->esEditable() && $usuario->tienePermiso('aereo.pedidos_retiro.modificar'))
                <form method="POST" class="tarjeta" enctype="multipart/form-data" action="{{ route('aereo.pedidos_retiro.documento', $p->id) }}">@csrf<h2>Subir documento</h2><input type="file" name="archivo" required><p style="margin-top:12px"><button class="btn" type="submit">Subir</button></p></form>
            @endif
            @if($p->estaEn('solicitado') && $usuario->tienePermiso('aereo.pedidos_retiro.cambiar_estado'))
                <form method="POST" class="tarjeta" action="{{ route('aereo.pedidos_retiro.procesar', $p->id) }}">@csrf<h2>Procesar</h2>
                    <label>Orden de retiro (PU) que lo atiende</label>
                    <select name="retiro_id"><option value="">Sin orden asociada</option>@foreach($ordenes as $o)<option value="{{ $o->id }}">{{ $o->numero }} · {{ $o->ubicacion_retiro ?: '—' }} ({{ $o->estado->nombre }})</option>@endforeach</select>
                    <p style="margin-top:12px"><button class="btn" type="submit">Marcar procesado</button></p></form>
            @endif
        </div>
        <div>
            <div class="tarjeta"><h2>Datos</h2><dl class="datos">
                <dt>Aerolínea</dt><dd>{{ $p->aerolinea_texto ?: '—' }}</dd><dt>Carga lista desde</dt><dd>{{ $p->listo_desde?->format('d/m/Y') ?? '—' }}</dd>
                <dt>Último día libre</dt><dd>{{ $p->ultimo_dia_libre?->format('d/m/Y') ?? '—' }}</dd><dt>Contacto</dt><dd>{{ $p->contacto ?: '—' }} {{ $p->telefono }}</dd>
                <dt>Orden PU</dt><dd>@if($p->retiro)<a href="{{ route('aereo.retiros.show', $p->retiro_id) }}">{{ $p->retiro->numero }}</a>@else — @endif</dd><dt>Notas</dt><dd>{{ $p->notas ?: '—' }}</dd></dl></div>
            @include('componentes.historial', ['historial' => $historial])
        </div>
    </div>
@endsection
