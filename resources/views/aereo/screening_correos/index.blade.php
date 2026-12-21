{{-- Bandeja de correos de certificado de screening: estado de cada uno y cuantas lineas esperan resolucion. --}}
@extends('layouts.app')
@section('titulo', 'Correos de screening')

@section('contenido')
    <div class="cabecera"><div><h1>Correos de screening</h1><div class="sub">Certificados recibidos, cruzados con el booking por AWB. Lo que no se puede aplicar solo queda acá para resolver.</div></div>
        @if(auth()->user()->tienePermiso('aereo.screening_correos.gestionar'))<a class="btn" href="{{ route('aereo.screening_correos.create') }}">Cargar correo</a>@endif
    </div>
    <p><a href="{{ route('aereo.screening_correos.index', ['pendientes' => $soloPendientes ? 0 : 1]) }}">{{ $soloPendientes ? 'Ver todos' : 'Ver solo con pendientes' }}</a></p>
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>#</th><th>Asunto</th><th>Recibido</th><th>Formato</th><th>Pendientes</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse($correos as $c)
                <tr>
                    <td><a href="{{ route('aereo.screening_correos.show', $c->id) }}">#{{ $c->id }}</a></td>
                    <td>{{ $c->asunto }}</td><td>{{ $c->recibido_en?->format('d/m/Y H:i') }}</td><td>{{ $c->formato ? strtoupper($c->formato) : '—' }}</td><td>{{ $c->abiertas }}</td>
                    <td><span class="etiqueta {{ $c->estado->codigo }}">{{ $c->estado->nombre }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="vacio">No hay correos.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $correos->links() }}
    </div>
@endsection
