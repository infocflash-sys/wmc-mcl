{{-- Apertura de una recepcion fisica de una guia (tipo de carga y observaciones). --}}
@extends('layouts.app')
@section('titulo', 'Abrir recepción')

@section('contenido')
    @php $awb = substr($guia->awb_normalizado, 0, 3) . '-' . substr($guia->awb_normalizado, 3); @endphp
    <div class="migas"><a href="{{ route('aereo.guias.show', $guia->id) }}">Guía {{ $awb }}</a> / Abrir recepción</div>
    <div class="cabecera"><div><h1>Abrir recepción</h1><div class="sub">Guía <span class="mono">{{ $awb }}</span> · {{ $guia->booking->cliente->nombre }} · {{ $recibidas }} de {{ $guia->piezas_declaradas }} piezas ya recibidas</div></div></div>

    <form method="POST" class="tarjeta" action="{{ route('aereo.recepciones.store') }}">
        @csrf
        <input type="hidden" name="guia_id" value="{{ $guia->id }}">
        <label>Tipo de carga *</label>
        <select name="tipo_carga_id" required>@foreach($tipos as $t)<option value="{{ $t->id }}" @selected(old('tipo_carga_id') == $t->id)>{{ $t->nombre }}</option>@endforeach</select>
        <div class="fila">
            <div><label>Empresa de transporte</label><select name="empresa_transporte_id"><option value="">—</option>@foreach($empresas as $e)<option value="{{ $e->id }}" @selected(old('empresa_transporte_id') == $e->id)>{{ $e->nombre }}</option>@endforeach</select></div>
            <div>@include('componentes.campo', ['nombre' => 'empresa_transporte_nueva', 'etiqueta' => '… o escribir una nueva', 'ayuda' => 'Si ya existe con otro formato (GEO&P / GEO & P) se reutiliza', 'attrs' => 'maxlength="120"'])</div>
        </div>
        <label>Observaciones</label>
        <textarea name="observaciones" maxlength="2000">{{ old('observaciones') }}</textarea>
        <p style="margin-top:20px" class="acciones"><button class="btn" type="submit">Abrir recepción</button><a class="btn secundario" href="{{ route('aereo.guias.show', $guia->id) }}">Cancelar</a></p>
    </form>
@endsection
