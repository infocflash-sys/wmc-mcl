{{-- Portal de clientes · Mi carga: nuevo booking propio y bookings abiertos para cargar guias. --}}
@extends('layouts.app')
@section('titulo', 'Mi carga')

@section('contenido')
    <div class="cabecera"><div><h1>Mi carga</h1><div class="sub">Cree sus bookings y cargue sus guías. Solo usted ve lo de su empresa.</div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif

    <form method="POST" class="tarjeta" action="{{ route('portal.bookings.store') }}">
        @csrf
        <h2>Nuevo booking</h2>
        <div class="grilla g2">
            <div><label for="vuelo_id">Vuelo</label>
                <select id="vuelo_id" name="vuelo_id" required>
                    <option value="">— elegir —</option>
                    @foreach($vuelos as $v)<option value="{{ $v->id }}" @selected(old('vuelo_id') == $v->id)>{{ $v->numero_vuelo }} · {{ $v->aerolinea->nombre }} · {{ $v->origen->codigo_iata }}→{{ $v->destino->codigo_iata }} · {{ $v->salida_programada?->format('d/m/Y H:i') }} UTC</option>@endforeach
                </select>@error('vuelo_id')<div class="error">{{ $message }}</div>@enderror</div>
            <div><label for="tipo_booking_id">Tipo de booking</label>
                <select id="tipo_booking_id" name="tipo_booking_id" required>
                    @foreach($tipos as $t)<option value="{{ $t->id }}" @selected(old('tipo_booking_id') == $t->id)>{{ $t->nombre }}</option>@endforeach
                </select></div>
            <div><label for="referencia">Referencia (opcional)</label><input type="text" id="referencia" name="referencia" maxlength="60" value="{{ old('referencia') }}"></div>
            <div><label for="observaciones">Observaciones (opcional)</label><input type="text" id="observaciones" name="observaciones" maxlength="2000" value="{{ old('observaciones') }}"></div>
        </div>
        <button class="btn" type="submit">Crear booking</button>
    </form>

    <div class="tarjeta">
        <h2>Mis bookings abiertos</h2>
        @if($abiertos->isEmpty())
            <p class="ayuda">No tiene bookings abiertos. Cree uno arriba para empezar a cargar guías.</p>
        @else
            <table class="tabla"><thead><tr><th>#</th><th>Vuelo</th><th>Referencia</th><th>Guías</th><th>Estado</th><th></th></tr></thead><tbody>
            @foreach($abiertos as $b)
                <tr><td>{{ $b->id }}</td><td>{{ $b->vuelo->numero_vuelo }} · {{ $b->vuelo->aerolinea->nombre }}</td><td>{{ $b->referencia ?? '—' }}</td><td>{{ $b->guias_count }}</td><td>{{ $b->estado->nombre }}</td>
                    <td><a class="btn secundario" href="{{ route('portal.booking', $b->id) }}">Cargar guías</a></td></tr>
            @endforeach
            </tbody></table>
        @endif
    </div>
@endsection
