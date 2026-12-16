{{-- Devoluciones de ULD a la aerolinea: lista y alta. --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('aereo.uld_devoluciones.modificar'); @endphp
@section('titulo', 'Devoluciones de ULD')

@section('contenido')
    <div class="cabecera"><div><h1>Devoluciones de ULD</h1><div class="sub">Comprobante de las ULD vacías que se devuelven a la aerolínea.</div></div></div>
    @if($puede)
        <form method="POST" action="{{ route('aereo.uld_devoluciones.store') }}" class="tarjeta fila">
            @csrf
            <div><label>Fecha y hora</label><input type="datetime-local" name="devuelta_en" required></div>
            <div><label>Recibió</label><input name="recibido_por" maxlength="120"></div>
            <div><label>Destino / aerolínea</label><input name="destino" maxlength="160"></div>
            <div><label>Total declarado</label><input type="number" name="total_declarado" min="0"></div>
            <div><label>ULD (una por línea)</label><textarea name="ulds" rows="3" required></textarea></div>
            <div><button class="boton">Registrar</button></div>
        </form>
    @endif
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Fecha</th><th>Recibió</th><th>Destino</th><th>ULD</th><th>Declaradas</th><th>Estado</th></tr></thead>
            <tbody>@forelse($devoluciones as $d)<tr class="{{ $d->estaEn('anulada') ? 'anulado' : '' }}"><td><a href="{{ route('aereo.uld_devoluciones.show', $d->id) }}">{{ $d->devuelta_en->format('d/m/Y H:i') }}</a></td><td>{{ $d->recibido_por }}</td><td>{{ $d->destino }}</td><td>{{ $d->ulds_count }}</td><td>{{ $d->total_declarado ?? '—' }}</td><td>{{ $d->estado->nombre }}</td></tr>@empty<tr><td colspan="6">No hay devoluciones.</td></tr>@endforelse</tbody>
        </table>
        {{ $devoluciones->links() }}
    </div>
@endsection
