{{-- Ficha de la guia (AWB): datos, progreso de recepcion, recepciones, acciones de estado, correccion e historial. --}}
@extends('layouts.app')
@php $awb = substr($guia->awb_normalizado, 0, 3) . '-' . substr($guia->awb_normalizado, 3); @endphp
@section('titulo', 'Guía ' . $awb)

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.guias.index') }}">Guías</a> / {{ $awb }}</div>
    <div class="cabecera">
        <div>
            <h1><span class="mono">{{ $awb }}</span> <span class="etiqueta {{ $guia->estado->codigo }}">{{ $guia->estado->nombre }}</span></h1>
            <div class="sub">{{ $guia->booking->cliente->nombre }} · <a href="{{ route('aereo.bookings.show', $guia->booking_id) }}">booking #{{ $guia->booking_id }}</a> · vuelo <a href="{{ route('aereo.vuelos.show', $guia->booking->vuelo_id) }}">{{ $guia->booking->vuelo->numero_vuelo }}</a></div>
        </div>
        <div class="acciones">
            @if(! $guia->estaEn('despachada') && ! $guia->estaEn('cancelada') && auth()->user()->tienePermiso('aereo.guias.modificar'))<a class="btn secundario" href="{{ route('aereo.guias.edit', $guia->id) }}">Editar</a>@endif
            @if(($guia->estaEn('pendiente') || $guia->estaEn('recibida_parcial')) && auth()->user()->tienePermiso('aereo.recepciones.crear'))<a class="btn" href="{{ route('aereo.recepciones.create', ['guia' => $guia->id]) }}">Abrir recepción</a>@endif
            @if(! $guia->estaEn('cancelada') && auth()->user()->tienePermiso('aereo.manifiestos.crear'))<a class="btn secundario" href="{{ route('aereo.manifiestos.create', ['guia' => $guia->id]) }}">Subir manifiesto</a>@endif
            @if(! $guia->estaEn('cancelada') && auth()->user()->tienePermiso('aereo.holds.crear'))<a class="btn secundario" href="{{ route('aereo.holds.create', ['guia' => $guia->id]) }}">Informar hold</a>@endif
        </div>
    </div>

    @include('componentes.autoria', ['modelo' => $guia])
    @include('componentes.acciones', ['modelo' => $guia, 'ruta' => 'aereo.guias.accion'])
    @include('aereo.guias._mover')
    {{-- Herramientas de contingencia y trazabilidad, en una sola fila (solo a quien tiene el permiso) --}}
    <div class="acciones" style="margin-top:10px">
        @if(auth()->user()->tienePermiso('aereo.guias.corregir') || auth()->user()->tienePermiso('aereo.guias.forzar_estado'))
            <a class="btn secundario chico" href="{{ route('correcciones.show', ['guia', $guia->id]) }}">Corregir datos / estado…</a>
        @endif
        @if(auth()->user()->tienePermiso('administracion.auditoria.ver'))
            <a class="btn secundario chico" href="{{ route('auditoria.registro', ['aereo_guias', $guia->id]) }}">Historial completo</a>
        @endif
    </div>

    @php $atipico = (float) $guia->peso_bruto_kg > 0 && (float) $guia->peso_cobrable_kg > (float) $guia->peso_bruto_kg * \App\Modulos\Aereo\Modelos\Guia::factorMaxCobrable(); @endphp
    @if($atipico && $guia->peso_cobrable_aprobado)
        <div class="aviso info" style="margin-top:16px">Peso cobrable atípico (más de {{ \App\Modulos\Aereo\Modelos\Guia::factorMaxCobrable() + 0 }}× el bruto) <strong>aprobado</strong>.</div>
    @endif
    @if(! $guia->peso_cobrable_aprobado && auth()->user()->tienePermiso('aereo.guias.aprobar_cobrable') && ! $guia->estaEn('despachada') && ! $guia->estaEn('cancelada'))
        <details style="margin-top:16px" class="tarjeta">
            <summary>Aprobar un peso cobrable atípico</summary>
            <form method="POST" action="{{ route('aereo.guias.aprobar_cobrable', $guia->id) }}">
                @csrf
                <label>Motivo de la aprobación *</label>
                <input type="text" name="motivo" maxlength="255" required>
                <p><button class="btn secundario" type="submit">Aprobar</button></p>
            </form>
        </details>
    @endif

    <div class="grilla g-lateral" style="margin-top:16px">
        <div>
            <div class="tarjeta">
                <h2>Recepción física: {{ $recibidas }} de {{ $guia->piezas_declaradas }} piezas</h2>
                @php $pct = $guia->piezas_declaradas > 0 ? min(100, round($recibidas * 100 / $guia->piezas_declaradas)) : 0; @endphp
                <div class="progreso {{ $pct < 100 ? 'parcial' : '' }}"><span style="width:{{ $pct }}%"></span></div>
            </div>
            <div class="tarjeta tabla-wrap">
                <h2>Recepciones ({{ $recepciones->count() }})</h2>
                <table>
                    <thead><tr><th>#</th><th>Tipo de carga</th><th>Bultos</th><th>Estado</th></tr></thead>
                    <tbody>
                    @forelse($recepciones as $r)
                        <tr><td><a href="{{ route('aereo.recepciones.show', $r->id) }}">#{{ $r->id }}</a></td><td>{{ $r->tipoCarga->nombre }}</td><td>{{ $r->bultos_count }}</td><td><span class="etiqueta {{ $r->estado->codigo }}">{{ $r->estado->nombre }}</span></td></tr>
                    @empty
                        <tr><td colspan="4" class="vacio">Sin recepciones todavía.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div>
            <div class="tarjeta">
                <h2>Datos</h2>
                <dl class="datos">
                    <dt>Piezas declaradas</dt><dd>{{ $guia->piezas_declaradas }}</dd>
                    <dt>Peso bruto</dt><dd>{{ number_format($guia->peso_bruto_kg, 3, ',', '.') }} kg</dd>
                    <dt>Peso cobrable</dt><dd>{{ number_format($guia->peso_cobrable_kg, 3, ',', '.') }} kg</dd>
                    <dt>AWB primer tramo</dt><dd>{{ $guia->awb_origen_normalizado ?: '—' }}</dd>
                    <dt>Mercancía peligrosa</dt><dd>{{ $guia->tiene_mercancia_peligrosa ? 'Sí' : 'No' }}</dd>
                    <dt>Baterías de litio</dt><dd>{{ $guia->tiene_baterias_litio ? 'Sí' : 'No' }}</dd>
                    <dt>Tipo de booking</dt><dd>{{ $guia->booking->tipo->nombre }}</dd>
                </dl>
            </div>
            @include('componentes.historial', ['historial' => $historial])
        </div>
    </div>
@endsection
