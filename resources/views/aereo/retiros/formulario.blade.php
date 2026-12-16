{{-- Alta y edicion de la cabecera de una orden de retiro (las lineas se cargan en la ficha). --}}
@extends('layouts.app')
@php $editar = $retiro->exists; @endphp
@section('titulo', $editar ? 'Editar ' . $retiro->numero : 'Nueva orden de retiro')

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.retiros.index') }}">Retiros</a> / {{ $editar ? $retiro->numero : 'Nueva' }}</div>
    <div class="cabecera"><div><h1>{{ $editar ? 'Editar ' . $retiro->numero : 'Nueva orden de retiro' }}</h1><div class="sub">El número (PU-…) lo otorga el sistema al guardar.</div></div></div>

    <form method="POST" class="tarjeta" action="{{ $editar ? route('aereo.retiros.update', $retiro->id) : route('aereo.retiros.store') }}">
        @csrf
        @if($editar) @method('PUT') @endif
        <div class="fila">
            <div>@include('componentes.campo', ['nombre' => 'empresa_transporte', 'etiqueta' => 'Empresa de transporte', 'valor' => $retiro->empresa_transporte, 'attrs' => 'maxlength="120"'])</div>
            <div>@include('componentes.campo', ['nombre' => 'agente_mcl', 'etiqueta' => 'Agente de MCL', 'valor' => $retiro->agente_mcl, 'attrs' => 'maxlength="120"'])</div>
        </div>
        <div class="fila">
            <div>@include('componentes.campo', ['nombre' => 'ubicacion_retiro', 'etiqueta' => 'Se retira en', 'valor' => $retiro->ubicacion_retiro, 'ayuda' => 'Aerolínea o handler: WFS, LATAM, NAS…', 'attrs' => 'maxlength="160"'])</div>
            <div>@include('componentes.campo', ['nombre' => 'ubicacion_entrega', 'etiqueta' => 'Se entrega en', 'valor' => $retiro->ubicacion_entrega, 'attrs' => 'maxlength="255"'])</div>
        </div>
        <div class="fila">
            <div>@include('componentes.campo', ['nombre' => 'retiro_programado_en', 'etiqueta' => 'Fecha y hora del retiro', 'tipo' => 'datetime-local', 'valor' => $retiro->retiro_programado_en?->format('Y-m-d\TH:i')])</div>
        </div>
        <label>Notas</label>
        <textarea name="notas" maxlength="2000">{{ old('notas', $retiro->notas) }}</textarea>
        <p style="margin-top:20px" class="acciones"><button class="btn" type="submit">Guardar</button><a class="btn secundario" href="{{ $editar ? route('aereo.retiros.show', $retiro->id) : route('aereo.retiros.index') }}">Cancelar</a></p>
    </form>
@endsection
