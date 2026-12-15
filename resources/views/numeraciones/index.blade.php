{{-- Contadores de documentos: prefijo, longitud y proximo numero (solo avanza). --}}
@extends('layouts.app')
@section('titulo', 'Numeraciones')
@php $puedeEditar = auth()->user()->tienePermiso('administracion.numeraciones.modificar'); @endphp

@section('contenido')
    <div class="cabecera"><div><h1>Numeraciones de documentos</h1><div class="sub">El contador solo avanza: un número otorgado no se reutiliza. El prefijo y la longitud rigen para los documentos futuros.</div></div></div>
    @error('siguiente_numero')<div class="aviso error">{{ $message }}</div>@enderror

    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Documento</th><th>Próximo número</th><th>Ejemplo</th><th>Estado</th></tr></thead>
            <tbody>
            @foreach($numeraciones as $n)
                <tr>
                    <td><strong>{{ $n->nombre }}</strong><div class="suave">{{ $n->descripcion }}</div><div class="suave mono" style="font-size:11px">{{ $n->codigo }}</div></td>
                    <td>
                        @if($puedeEditar)
                            <form method="POST" action="{{ route('numeraciones.update', $n) }}" style="display:flex; gap:6px; flex-wrap:wrap">
                                @csrf @method('PUT')
                                <input type="text" name="prefijo" value="{{ $n->prefijo }}" placeholder="Prefijo" maxlength="12" style="width:110px">
                                <input type="number" name="longitud" value="{{ $n->longitud }}" min="1" max="15" title="Dígitos" style="width:70px">
                                <input type="number" name="siguiente_numero" value="{{ $n->siguiente_numero }}" min="{{ $n->siguiente_numero }}" style="width:120px">
                                <input type="text" name="motivo" placeholder="Motivo" required style="width:140px">
                                <button class="btn secundario chico" type="submit">Guardar</button>
                            </form>
                        @else
                            {{ $n->siguiente_numero }}
                        @endif
                    </td>
                    <td class="mono">{{ $n->prefijo . str_pad((string) $n->siguiente_numero, $n->longitud, '0', STR_PAD_LEFT) }}</td>
                    <td><span class="etiqueta {{ $n->estado->codigo }}">{{ $n->estado->nombre }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
