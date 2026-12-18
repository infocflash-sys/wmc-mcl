{{-- Ficha de la recepcion: progreso de piezas, bultos (alta multiple y anulacion con motivo), datos e historial. --}}
@extends('layouts.app')
@php $awb = substr($guia->awb_normalizado, 0, 3) . '-' . substr($guia->awb_normalizado, 3); @endphp
@section('titulo', 'Recepción #' . $recepcion->id)

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.recepciones.index') }}">Recepciones</a> / #{{ $recepcion->id }}</div>
    <div class="cabecera">
        <div>
            <h1>Recepción #{{ $recepcion->id }} <span class="etiqueta {{ $recepcion->estado->codigo }}">{{ $recepcion->estado->nombre }}</span></h1>
            <div class="sub">Guía <a class="mono" href="{{ route('aereo.guias.show', $guia->id) }}">{{ $awb }}</a> · {{ $guia->booking->cliente->nombre }} · {{ $recepcion->tipoCarga->nombre }}</div>
        </div>
    </div>

    @include('componentes.autoria', ['modelo' => $recepcion])
    @include('componentes.acciones', ['modelo' => $recepcion, 'ruta' => 'aereo.recepciones.accion'])

    <div class="tarjeta" style="margin-top:16px">
        @php $pct = $guia->piezas_declaradas > 0 ? min(100, round($recibidas * 100 / $guia->piezas_declaradas)) : 0; @endphp
        <h2>Piezas de la guía recibidas: {{ $recibidas }} de {{ $guia->piezas_declaradas }}</h2>
        <div class="progreso {{ $pct < 100 ? 'parcial' : '' }}"><span style="width:{{ $pct }}%"></span></div>
    </div>

    <div class="grilla g-lateral">
        <div>
            <div class="tarjeta tabla-wrap">
                <h2>Bultos de esta recepción ({{ $bultos->count() }})</h2>
                <table>
                    <thead><tr><th>Pieza</th><th>Código de barras</th><th class="derecha">Peso kg</th><th>Medidas cm</th><th>Embalaje</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    @forelse($bultos as $b)
                        <tr class="{{ $b->estado->codigo === 'anulado' ? 'anulado' : '' }}">
                            <td><strong>{{ $b->numero_pieza }}</strong></td>
                            <td class="mono">{{ $b->codigo_barras ?: '—' }}</td>
                            <td class="derecha">{{ $b->peso_kg !== null ? number_format($b->peso_kg, 2, ',', '.') : '—' }}</td>
                            <td>@if($b->largo_cm){{ $b->largo_cm + 0 }}×{{ $b->ancho_cm + 0 }}×{{ $b->alto_cm + 0 }}@else — @endif</td>
                            <td>{{ $b->tipo_embalaje ?: '—' }}</td>
                            <td><span class="etiqueta {{ $b->estado->codigo }}">{{ $b->estado->nombre }}</span></td>
                            <td>
                                @if($b->estado->codigo === 'recibido' && $recepcion->admiteBultos() && auth()->user()->tienePermiso('aereo.bultos.cambiar_estado'))
                                    <button type="button" class="btn peligro chico" data-dialogo="anular-{{ $b->id }}">Anular</button>
                                    <dialog id="anular-{{ $b->id }}">
                                        <form method="POST" action="{{ route('aereo.recepciones.bultos.anular', [$recepcion->id, $b->id]) }}">
                                            @csrf
                                            <h3>Anular bulto #{{ $b->numero_pieza }}</h3>
                                            <p class="suave">El bulto no se borra: queda anulado con su motivo.</p>
                                            <textarea name="motivo" required maxlength="255" placeholder="Motivo (obligatorio)"></textarea>
                                            <div class="pie-dialogo"><button class="btn secundario" data-cerrar>Volver</button><button class="btn peligro" type="submit">Anular bulto</button></div>
                                        </form>
                                    </dialog>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="vacio">Todavía no se registraron bultos.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            @if($recepcion->admiteBultos() && auth()->user()->tienePermiso('aereo.bultos.crear'))
                <form method="POST" class="tarjeta" action="{{ route('aereo.recepciones.bultos', $recepcion->id) }}">
                    @csrf
                    <h2>Registrar bultos</h2>
                    <div class="fila">
                        <div>@include('componentes.campo', ['nombre' => 'numero_inicial', 'etiqueta' => 'Primera pieza Nº', 'tipo' => 'number', 'valor' => $siguiente, 'requerido' => true, 'attrs' => 'min="1"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'cantidad', 'etiqueta' => 'Cantidad de bultos iguales', 'tipo' => 'number', 'valor' => 1, 'requerido' => true, 'attrs' => 'min="1" max="500"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'peso_kg', 'etiqueta' => 'Peso c/u (en la unidad elegida)', 'tipo' => 'number', 'attrs' => 'step="0.001" min="0"'])</div>
                    </div>
                    <div class="fila">
                        <div>@include('componentes.campo', ['nombre' => 'largo_cm', 'etiqueta' => 'Largo', 'tipo' => 'number', 'attrs' => 'step="0.01" min="0"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'ancho_cm', 'etiqueta' => 'Ancho', 'tipo' => 'number', 'attrs' => 'step="0.01" min="0"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'alto_cm', 'etiqueta' => 'Alto', 'tipo' => 'number', 'attrs' => 'step="0.01" min="0"'])</div>
                    </div>
                    <div class="fila">
                        <div><label>Unidad de peso</label><select name="unidad_peso"><option value="kg">kg</option><option value="lb">lb (se convierte a kg)</option></select></div>
                        <div><label>Unidad de medidas</label><select name="unidad_medida"><option value="cm">cm</option><option value="in">in (se convierte a cm)</option></select></div>
                        <div>@include('componentes.campo', ['nombre' => 'tipo_embalaje', 'etiqueta' => 'Embalaje', 'attrs' => 'maxlength="40"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'codigo_barras', 'etiqueta' => 'Código de barras', 'ayuda' => 'Solo cuando se registra un bulto a la vez.', 'attrs' => 'maxlength="60"'])</div>
                    </div>
                    <p style="margin-top:16px"><button class="btn" type="submit">Registrar</button></p>
                </form>
            @endif
        </div>
        <div>
            <div class="tarjeta">
                <h2>Datos</h2>
                <dl class="datos">
                    <dt>Empresa de transporte</dt><dd>{{ $recepcion->empresaTransporte?->nombre ?? '—' }}</dd>
                    <dt>Observaciones</dt><dd>{{ $recepcion->observaciones ?: '—' }}</dd>
                    <dt>Vuelo</dt><dd><a href="{{ route('aereo.vuelos.show', $guia->booking->vuelo_id) }}">{{ $guia->booking->vuelo->numero_vuelo }}</a></dd>
                </dl>
            </div>
            @include('componentes.historial', ['historial' => $historial])
        </div>
    </div>
@endsection
