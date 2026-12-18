{{-- Bitácora de envíos de una alerta: cuándo corrió, resultado y los clientes incluidos con el valor que disparó la regla. --}}
@extends('layouts.app')
@section('titulo', 'Bitácora · ' . $regla->nombre)

@section('contenido')
    <div class="cabecera"><div><h1>Bitácora: {{ $regla->nombre }}</h1><div class="sub">Últimos 100 envíos.</div></div><div class="acciones"><a class="btn secundario" href="{{ route('alertas_saldo.index') }}">Alertas</a></div></div>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>Fecha</th><th>Origen</th><th>Resultado</th><th class="num">Clientes</th><th class="num">Destinatarios</th><th>Detalle</th></tr></thead><tbody>
    @forelse($envios as $e)
        <tr><td>{{ $e->ejecutado_en->format('d/m/Y H:i') }}</td><td>{{ $e->manual ? 'Manual' : 'Programado' }}</td><td>{{ $e->estado->nombre }}</td><td class="num">{{ $e->clientes }}</td><td class="num">{{ $e->destinatarios }}</td>
            <td>{{ $e->detalle }}@if($e->incluidos->isNotEmpty())<br><small>{{ $e->incluidos->map(fn ($i) => $i->cliente->nombre . ' (' . number_format((float) $i->valor, 2, ',', '.') . ')')->implode(' · ') }}</small>@endif</td></tr>
    @empty
        <tr><td colspan="6">Esta alerta todavía no se envió.</td></tr>
    @endforelse
    </tbody></table></div>
@endsection
