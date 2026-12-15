{{-- Configuracion aerea de un cliente: tipo de booking habitual, screening, transporte y pedido de retiro. --}}
@extends('layouts.app')
@section('titulo', 'Configuración aérea de ' . $cliente->nombre)
@php $edita = auth()->user()->tienePermiso('aereo.clientes_config.modificar'); @endphp

@section('contenido')
    <div class="migas"><a href="{{ route('clientes.index') }}">Clientes</a> / <a href="{{ route('clientes.show', $cliente->id) }}">{{ $cliente->nombre }}</a> / Configuración aérea</div>
    <div class="cabecera"><h1>Configuración aérea — {{ $cliente->nombre }}</h1></div>
    <form method="POST" class="tarjeta" style="max-width:640px" action="{{ route('aereo.clientes.config.guardar', $cliente->id) }}">
        @csrf @method('PUT')
        <label for="tipo_booking_defecto_id">Tipo de booking habitual</label>
        <select id="tipo_booking_defecto_id" name="tipo_booking_defecto_id" @disabled(! $edita)>
            <option value="">— sin definir —</option>
            @foreach($tipos as $t)<option value="{{ $t->id }}" @selected(old('tipo_booking_defecto_id', $config->tipo_booking_defecto_id) == $t->id)>{{ $t->nombre }}</option>@endforeach
        </select>
        <label for="modo_screening">Screening</label>
        <select id="modo_screening" name="modo_screening" @disabled(! $edita)>
            @foreach(\App\Modulos\Aereo\Modelos\ClienteConfigAereo::MODOS_SCREENING as $k => $n)<option value="{{ $k }}" @selected(old('modo_screening', $config->modo_screening) === $k)>{{ $n }}</option>@endforeach
        </select>
        @error('modo_screening')<div class="error-campo">{{ $message }}</div>@enderror
        <label class="check"><input type="checkbox" name="transporte_habilitado" value="1" @checked(old('transporte_habilitado', $config->transporte_habilitado)) @disabled(! $edita)> Se le gestiona el transporte</label>
        <label class="check"><input type="checkbox" name="solo_pedido_retiro" value="1" @checked(old('solo_pedido_retiro', $config->solo_pedido_retiro)) @disabled(! $edita)> Trabaja solo con pedido de retiro</label>
        @if($edita)<p style="margin-top:16px"><button class="btn" type="submit">Guardar</button></p>@endif
    </form>
@endsection
