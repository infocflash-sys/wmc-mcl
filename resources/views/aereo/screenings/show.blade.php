{{-- Screening de un booking: datos de la revision, avance de piezas, certificado con versiones, acciones de estado e historial. --}}
@extends('layouts.app')
@php $usuario = auth()->user(); @endphp
@section('titulo', 'Screening · booking #' . $b->id)

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.bookings.show', $b->id) }}">Booking #{{ $b->id }}</a> / Screening</div>
    <div class="cabecera"><div>
        <h1>Screening @if($s->exists)<span class="etiqueta {{ $s->estado->codigo }}">{{ $s->estado->nombre }}</span>@endif</h1>
        <div class="sub">{{ $b->cliente->nombre }} @if($s->exists)· {{ $s->piezas_verificadas }} de {{ $s->piezas_total }} piezas verificadas ({{ $s->avance() }} %)@endif</div>
    </div></div>
    @if($s->exists)
        @include('componentes.autoria', ['modelo' => $s])
        @include('componentes.acciones', ['modelo' => $s, 'ruta' => 'aereo.screenings.accion'])
    @endif

    {{-- Avance por AWB: cada guia del booking con sus piezas, estado y certificados (los reemplazados no suman). --}}
    @if($s->exists && $s->awbs->isNotEmpty())
        <div class="tarjeta tabla-wrap" style="margin-top:16px"><h2>Avance por AWB</h2>
            <table><thead><tr><th>AWB</th><th>Estado</th><th>Verificadas</th><th>Declaradas</th><th>Certificados</th></tr></thead><tbody>
                @foreach($s->awbs as $a)
                    <tr><td>{{ $a->awbVisible() }}</td><td>{{ $a->estado->nombre }}{{ $a->excede ? ' · excede lo declarado (revisar)' : '' }}</td><td>{{ $a->piezas_verificadas }}</td><td>{{ $a->piezas_declaradas }}</td><td>{{ $a->certificados->where('estado_id', $vigente)->count() }} vigentes · {{ $a->certificados->where('estado_id', '!=', $vigente)->count() }} reemplazados</td></tr>
                @endforeach
            </tbody></table>
        </div>
    @endif

    <div class="grilla g-lateral" style="margin-top:16px">
        <div>
            @if($usuario->tienePermiso('aereo.screenings.modificar'))
                <form method="POST" class="tarjeta" action="{{ route('aereo.screenings.guardar', $b->id) }}">
                    @csrf
                    <h2>{{ $s->exists ? 'Actualizar' : 'Registrar' }} screening</h2>
                    <div class="fila">
                        <div>@include('componentes.campo', ['nombre' => 'piezas_total', 'etiqueta' => 'Piezas totales', 'tipo' => 'number', 'valor' => $s->piezas_total ?? 0, 'requerido' => true, 'attrs' => 'min="0"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'piezas_verificadas', 'etiqueta' => 'Piezas verificadas', 'tipo' => 'number', 'valor' => $s->piezas_verificadas ?? 0, 'requerido' => true, 'attrs' => 'min="0"'])</div>
                    </div>
                    <div class="fila">
                        <div>@include('componentes.campo', ['nombre' => 'revisado_en', 'etiqueta' => 'Fecha y hora de la revisión', 'tipo' => 'datetime-local', 'valor' => $s->revisado_en?->format('Y-m-d\TH:i')])</div>
                        <div>@include('componentes.campo', ['nombre' => 'uld', 'etiqueta' => 'ULD', 'valor' => $s->uld, 'attrs' => 'maxlength="40"'])</div>
                    </div>
                    <div class="fila">
                        <div>@include('componentes.campo', ['nombre' => 'mawb', 'etiqueta' => 'MAWB', 'valor' => $s->mawb, 'attrs' => 'maxlength="24"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'awb', 'etiqueta' => 'AWB', 'valor' => $s->awb, 'attrs' => 'maxlength="24"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'piezas_revisadas', 'etiqueta' => 'Piezas de la revisión', 'tipo' => 'number', 'valor' => $s->piezas_revisadas, 'attrs' => 'min="0"'])</div>
                    </div>
                    <div class="fila">
                        <div>@include('componentes.campo', ['nombre' => 'equipo_screening', 'etiqueta' => 'Equipo / screener', 'valor' => $s->equipo_screening, 'attrs' => 'maxlength="120"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'representante_mcl', 'etiqueta' => 'Representante de MCL', 'valor' => $s->representante_mcl, 'attrs' => 'maxlength="120"'])</div>
                    </div>
                    <p style="margin-top:12px"><button class="btn" type="submit">Guardar</button></p>
                </form>
            @endif
        </div>
        <div>
            @if($s->exists)
                <div class="tarjeta tabla-wrap"><h2>Certificado</h2>
                    <table><tbody>@forelse($s->documentos as $d)<tr class="{{ $d->estado->codigo === 'reemplazado' ? 'anulado' : '' }}"><td>v{{ $d->version }}</td><td><a href="{{ route('documentos.descargar', $d->id) }}">{{ $d->nombre_original }}</a></td></tr>@empty<tr><td class="vacio">Sin certificado.</td></tr>@endforelse</tbody></table>
                </div>
                @if($usuario->tienePermiso('aereo.screenings.modificar'))
                    <form method="POST" class="tarjeta" enctype="multipart/form-data" action="{{ route('aereo.screenings.certificado', $b->id) }}">@csrf<h2>Subir certificado</h2><input type="file" name="archivo" required><p style="margin-top:12px"><button class="btn" type="submit">Subir</button></p></form>
                @endif
                @include('componentes.historial', ['historial' => $historial])
            @endif
        </div>
    </div>
@endsection
