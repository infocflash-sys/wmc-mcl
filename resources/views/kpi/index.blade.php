{{-- KPI y costos: indice de tableros. --}}
@extends('layouts.app')
@section('titulo', 'KPI y costos')

@section('contenido')
    <div class="cabecera"><div><h1>KPI y costos</h1><div class="sub">Tableros de solo lectura sobre los hechos de la operación.</div></div></div>
    <div class="tarjeta"><h2><a href="{{ route('kpi.tablero', 'tiempos') }}">Tiempos por guía</a></h2><p>Cuánto tarda cada cliente desde el ingreso físico hasta la salida de bodega y hasta la llegada a la aerolínea.</p></div>
    <div class="tarjeta"><h2><a href="{{ route('kpi.tablero', 'metas') }}">Metas de kilos por ULD</a></h2><p>Meta por cliente y aerolínea contra el promedio real cargado en cada tipo de ULD.</p></div>
    <div class="tarjeta"><h2><a href="{{ route('kpi.tablero', 'costos') }}">Costos por día</a></h2><p>Costo por etapa (documental, recepción, producción, screening, indirectos) y costo por kilo producido.</p></div>
@endsection
