{{-- Subida de un Excel/CSV de bolsas como version nueva del manifiesto de una guia. --}}
@extends('layouts.app')
@section('titulo', 'Subir manifiesto')

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.guias.show', $guia->id) }}">Guía {{ $guia->awb_normalizado }}</a> / Subir manifiesto</div>
    <div class="cabecera"><div><h1>Subir manifiesto</h1><div class="sub">{{ $guia->booking->cliente->nombre }} · {{ $guia->piezas_declaradas }} piezas declaradas</div></div></div>
    <form method="POST" class="tarjeta" enctype="multipart/form-data" action="{{ route('aereo.manifiestos.store') }}">
        @csrf
        <input type="hidden" name="guia_id" value="{{ $guia->id }}">
        <label>Archivo (.xlsx o .csv)</label>
        <input type="file" name="archivo" accept=".xlsx,.csv,.txt" required>
        <p class="suave">Una fila por bolsa. Columnas: código de bolsa, paquetes, kg (con o sin títulos). Si ya había un manifiesto, este lo reemplaza como versión nueva.</p>
        <p class="acciones"><button class="btn" type="submit">Cargar</button><a class="btn secundario" href="{{ route('aereo.guias.show', $guia->id) }}">Cancelar</a></p>
    </form>
@endsection
