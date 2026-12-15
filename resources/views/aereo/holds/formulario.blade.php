{{-- Alta de un hold sobre una guia (si trae bolsa o caja). --}}
@extends('layouts.app')
@section('titulo', 'Informar hold')

@section('contenido')
    @php $awb = substr($guia->awb_normalizado, 0, 3) . '-' . substr($guia->awb_normalizado, 3); @endphp
    <div class="migas"><a href="{{ route('aereo.guias.show', $guia->id) }}">Guía {{ $awb }}</a> / Informar hold</div>
    <div class="cabecera"><div><h1>Informar hold</h1><div class="sub">Guía <span class="mono">{{ $awb }}</span> · {{ $guia->booking->cliente->nombre }} · vuelo {{ $guia->booking->vuelo->numero_vuelo }}</div></div></div>

    <form method="POST" class="tarjeta" action="{{ route('aereo.holds.store') }}">
        @csrf
        <input type="hidden" name="guia_id" value="{{ $guia->id }}">
        <label><input type="checkbox" name="tiene_bolsa" value="1" @checked(old('tiene_bolsa'))> La carga retenida viene en bolsa</label>
        <label><input type="checkbox" name="tiene_caja" value="1" @checked(old('tiene_caja'))> La carga retenida viene en caja</label>
        <p style="margin-top:20px" class="acciones"><button class="btn" type="submit">Informar hold</button><a class="btn secundario" href="{{ route('aereo.guias.show', $guia->id) }}">Cancelar</a></p>
    </form>
@endsection
