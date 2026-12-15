{{-- Alta y edicion de un vuelo; las horas se escriben en hora local del aeropuerto de origen y se guardan en UTC. --}}
@extends('layouts.app')
@section('titulo', $vuelo->exists ? 'Editar vuelo' : 'Nuevo vuelo')

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.vuelos.index') }}">Vuelos</a> / {{ $vuelo->exists ? 'Editar ' . $vuelo->numero_vuelo : 'Nuevo' }}</div>
    <div class="cabecera"><h1>{{ $vuelo->exists ? 'Editar vuelo ' . $vuelo->numero_vuelo : 'Nuevo vuelo' }}</h1></div>

    <form method="POST" class="tarjeta" action="{{ $vuelo->exists ? route('aereo.vuelos.update', $vuelo->id) : route('aereo.vuelos.store') }}">
        @csrf
        @if($vuelo->exists) @method('PUT') @endif

        <div class="fila">
            <div>
                <label>Aerolínea *</label>
                <select name="aerolinea_id" required>
                    <option value="">Elegir…</option>
                    @foreach($aerolineas as $a)<option value="{{ $a->id }}" @selected(old('aerolinea_id', $vuelo->aerolinea_id) == $a->id)>{{ $a->nombre }} ({{ $a->codigo_iata }} · {{ $a->prefijo_awb }})</option>@endforeach
                </select>
                @error('aerolinea_id')<div class="error-campo">{{ $message }}</div>@enderror
            </div>
            <div>@include('componentes.campo', ['nombre' => 'numero_vuelo', 'etiqueta' => 'Número de vuelo', 'valor' => $vuelo->numero_vuelo, 'requerido' => true, 'attrs' => 'maxlength="12" style="text-transform:uppercase"'])</div>
        </div>

        <div class="fila">
            <div>
                <label>Origen *</label>
                <select name="origen_aeropuerto_id" required>
                    <option value="">Elegir…</option>
                    @foreach($aeropuertos as $a)<option value="{{ $a->id }}" @selected(old('origen_aeropuerto_id', $vuelo->origen_aeropuerto_id) == $a->id)>{{ $a->codigo_iata }} — {{ $a->ciudad }} ({{ $a->zona_horaria }})</option>@endforeach
                </select>
                @error('origen_aeropuerto_id')<div class="error-campo">{{ $message }}</div>@enderror
            </div>
            <div>
                <label>Destino *</label>
                <select name="destino_aeropuerto_id" required>
                    <option value="">Elegir…</option>
                    @foreach($aeropuertos as $a)<option value="{{ $a->id }}" @selected(old('destino_aeropuerto_id', $vuelo->destino_aeropuerto_id) == $a->id)>{{ $a->codigo_iata }} — {{ $a->ciudad }}</option>@endforeach
                </select>
                @error('destino_aeropuerto_id')<div class="error-campo">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="fila">
            <div>@include('componentes.campo', ['nombre' => 'salida_programada', 'etiqueta' => 'Salida programada', 'tipo' => 'datetime-local', 'valor' => $vuelo->salidaLocal()?->format('Y-m-d\TH:i'), 'requerido' => true, 'ayuda' => 'Hora local del aeropuerto de origen.'])</div>
            <div>@include('componentes.campo', ['nombre' => 'corte_documentos', 'etiqueta' => 'Corte de documentos', 'tipo' => 'datetime-local', 'valor' => $vuelo->corteLocal()?->format('Y-m-d\TH:i'), 'ayuda' => 'Opcional. No puede ser posterior a la salida.'])</div>
        </div>

        <label class="check"><input type="checkbox" name="compartido" value="1" @checked(old('compartido', $vuelo->compartido))> Vuelo compartido entre varios clientes</label>

        <p style="margin-top:20px" class="acciones">
            <button class="btn" type="submit">{{ $vuelo->exists ? 'Guardar cambios' : 'Crear vuelo' }}</button>
            <a class="btn secundario" href="{{ $vuelo->exists ? route('aereo.vuelos.show', $vuelo->id) : route('aereo.vuelos.index') }}">Cancelar</a>
        </p>
    </form>
@endsection
