{{-- Ficha del hold: datos, foto con todas sus versiones, instruccion del cliente, liberacion, acciones e historial. --}}
@extends('layouts.app')
@php $awb = substr($guia->awb_normalizado, 0, 3) . '-' . substr($guia->awb_normalizado, 3); $usuario = auth()->user(); $abierto = ! $hold->estaEn('completado'); @endphp
@section('titulo', 'Hold #' . $hold->id)

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.holds.index') }}">Holds</a> / #{{ $hold->id }}</div>
    <div class="cabecera">
        <div>
            <h1>Hold #{{ $hold->id }} <span class="etiqueta {{ $hold->estado->codigo }}">{{ $hold->estado->nombre }}</span></h1>
            <div class="sub">Guía <a class="mono" href="{{ route('aereo.guias.show', $guia->id) }}">{{ $awb }}</a> · {{ $guia->booking->cliente->nombre }} · vuelo <a href="{{ route('aereo.vuelos.show', $guia->booking->vuelo_id) }}">{{ $guia->booking->vuelo->numero_vuelo }}</a></div>
        </div>
    </div>

    @include('componentes.autoria', ['modelo' => $hold])
    @include('componentes.acciones', ['modelo' => $hold, 'ruta' => 'aereo.holds.accion'])

    <div class="grilla g-lateral" style="margin-top:16px">
        <div>
            <div class="tarjeta tabla-wrap">
                <h2>Foto del hold ({{ $fotos->count() }} versión/es)</h2>
                <table>
                    <thead><tr><th>Versión</th><th>Archivo</th><th>Subida</th><th>Estado</th></tr></thead>
                    <tbody>
                    @forelse($fotos as $f)
                        <tr class="{{ $f->estado->codigo === 'reemplazado' ? 'anulado' : '' }}">
                            <td><strong>v{{ $f->version }}</strong></td>
                            <td><a href="{{ route('documentos.descargar', $f->id) }}">{{ $f->nombre_original }}</a></td>
                            <td>{{ $f->created_at->format('d/m/Y H:i') }}</td>
                            <td><span class="etiqueta {{ $f->estado->codigo }}">{{ $f->estado->nombre }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="vacio">Todavía no se cargó la foto.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            @if($abierto && $usuario->tienePermiso('aereo.holds.modificar'))
                <form method="POST" class="tarjeta" enctype="multipart/form-data" action="{{ route('aereo.holds.foto', $hold->id) }}">
                    @csrf
                    <h2>{{ $fotos->isEmpty() ? 'Cargar foto' : 'Cargar una nueva versión de la foto' }}</h2>
                    <input type="file" name="foto" required accept=".jpg,.jpeg,.png,.webp,.pdf">
                    @error('foto')<div class="error-campo">{{ $message }}</div>@enderror
                    <div class="ayuda">JPG, PNG, WEBP o PDF, hasta 10 MB. La versión anterior se conserva.</div>
                    <p style="margin-top:12px"><button class="btn" type="submit">Subir</button></p>
                </form>
            @endif

            @if($hold->estaEn('pendiente_instruccion') && $usuario->tienePermiso('aereo.holds.cambiar_estado'))
                <form method="POST" class="tarjeta" action="{{ route('aereo.holds.instruccion', $hold->id) }}">
                    @csrf
                    <h2>Instrucción del cliente: volar en otro vuelo</h2>
                    <div class="fila">
                        <div>@include('componentes.campo', ['nombre' => 'vuelo_alterno_numero', 'etiqueta' => 'Vuelo', 'requerido' => true, 'attrs' => 'maxlength="30"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'vuelo_alterno_fecha', 'etiqueta' => 'Fecha y hora', 'tipo' => 'datetime-local'])</div>
                    </div>
                    <div class="fila">
                        <div>@include('componentes.campo', ['nombre' => 'vuelo_alterno_mawb', 'etiqueta' => 'MAWB', 'attrs' => 'maxlength="30"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'vuelo_alterno_awb', 'etiqueta' => 'AWB', 'attrs' => 'maxlength="30"'])</div>
                    </div>
                    <p style="margin-top:12px"><button class="btn" type="submit">Registrar instrucción y completar</button></p>
                </form>
            @endif

            @if(($hold->estaEn('foto_tomada') || $hold->estaEn('pendiente_instruccion')) && $usuario->tienePermiso('aereo.holds.cambiar_estado'))
                <form method="POST" class="tarjeta" action="{{ route('aereo.holds.liberar', $hold->id) }}">
                    @csrf
                    <h2>Liberación por la autoridad</h2>
                    @include('componentes.campo', ['nombre' => 'liberado_por', 'etiqueta' => 'Liberado por', 'requerido' => true, 'attrs' => 'maxlength="120"'])
                    <label>Notas</label>
                    <textarea name="notas_cbp" maxlength="2000">{{ old('notas_cbp') }}</textarea>
                    <p style="margin-top:12px"><button class="btn" type="submit">Liberar y completar</button></p>
                </form>
            @endif
        </div>
        <div>
            <div class="tarjeta">
                <h2>Datos</h2>
                <dl class="datos">
                    <dt>Bolsa</dt><dd>{{ $hold->tiene_bolsa ? 'Sí' : 'No' }}</dd>
                    <dt>Caja</dt><dd>{{ $hold->tiene_caja ? 'Sí' : 'No' }}</dd>
                    <dt>Notas de la autoridad</dt><dd>{{ $hold->notas_cbp ?: '—' }}</dd>
                    <dt>Liberado por</dt><dd>{{ $hold->liberado_por ?: '—' }}@if($hold->liberado_en) · {{ $hold->liberado_en->format('d/m/Y H:i') }}@endif</dd>
                    <dt>Instrucción</dt><dd>@if($hold->instruccion)Volar en el vuelo {{ $hold->vuelo_alterno_numero }}@if($hold->vuelo_alterno_fecha) ({{ $hold->vuelo_alterno_fecha->format('d/m/Y H:i') }})@endif @else — @endif</dd>
                </dl>
            </div>
            @include('componentes.historial', ['historial' => $historial])
        </div>
    </div>
@endsection
