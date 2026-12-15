{{-- Lista de tipos de elemento con la cantidad de estados y de transiciones. --}}
@extends('layouts.app')
@section('titulo', 'Estados')

@section('contenido')
    <div class="cabecera"><div><h1>Estados y circuito</h1><div class="sub">Cada tipo de elemento tiene sus estados y las transiciones permitidas entre ellos. Nada se borra: se desactiva.</div></div></div>
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Tipo de elemento</th><th class="derecha">Estados activos</th><th class="derecha">Transiciones activas</th><th></th></tr></thead>
            <tbody>
            @foreach($entidades as $e)
                <tr>
                    <td><strong>{{ $e->entidad }}</strong>@if(($transiciones[$e->entidad] ?? 0) === 0) <span class="etiqueta">estado libre</span>@endif</td>
                    <td class="derecha">{{ $e->activos }} / {{ $e->estados }}</td>
                    <td class="derecha">{{ $transiciones[$e->entidad] ?? 0 }}</td>
                    <td><a href="{{ route('estados.show', $e->entidad) }}">Ver y administrar</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
