{{-- Alertas de saldo: reglas programadas, su estado, ultimo envio y acciones (editar, pausar, enviar ahora, bitácora). --}}
@extends('layouts.app')
@section('titulo', 'Alertas de saldo')

@section('contenido')
    @php $gestiona = auth()->user()->tienePermiso('cuenta_corriente.alertas.gestionar'); @endphp
    <div class="cabecera"><div><h1>Alertas de saldo</h1><div class="sub">Avisos por mail a los destinatarios cuando los saldos de los clientes cumplen una regla.</div></div>
        <div class="acciones">@if($gestiona)<a class="btn" href="{{ route('alertas_saldo.create') }}">Nueva alerta</a>@endif</div></div>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>Alerta</th><th>Regla</th><th>Frecuencia</th><th>Destinatarios</th><th>Último envío</th><th>Estado</th><th></th></tr></thead><tbody>
    @forelse($reglas as $r)
        @php $ult = $r->envios->first(); $dias = ['1' => 'lun', '2' => 'mar', '3' => 'mié', '4' => 'jue', '5' => 'vie', '6' => 'sáb', '7' => 'dom']; @endphp
        <tr><td><b>{{ $r->nombre }}</b>@if($r->cliente)<br><small>{{ $r->cliente->nombre }}</small>@endif</td>
            <td>{{ $catalogo[$r->condicion][0] ?? $r->condicion }} {{ number_format((float) $r->umbral, 2, ',', '.') }} {{ $catalogo[$r->condicion][1] ?? '' }}</td>
            <td>{{ ucfirst($r->frecuencia) }}@if($r->frecuencia === 'semanal') ({{ collect(explode(',', $r->dias_semana))->map(fn ($x) => $dias[$x] ?? $x)->implode(', ') }})@elseif($r->frecuencia === 'mensual') (día {{ $r->dia_mes }})@endif a las {{ substr($r->hora, 0, 5) }}@if($r->reaviso_dias)<br><small>no repite antes de {{ $r->reaviso_dias }} d</small>@endif</td>
            <td>{{ $r->destinatarios->filter(fn ($d) => $d->estaEn('activo'))->count() }}</td>
            <td>@if($ult){{ $ult->ejecutado_en->format('d/m/Y H:i') }}<br><small>{{ $ult->estado->nombre }} · {{ $ult->clientes }} clientes</small>@else Nunca @endif</td>
            <td>{{ $r->estado->nombre }}</td>
            <td style="white-space:nowrap"><a href="{{ route('alertas_saldo.envios', $r->id) }}">Bitácora</a>
                @if($gestiona) · <a href="{{ route('alertas_saldo.edit', $r->id) }}">Editar</a>
                    <form method="POST" action="{{ route('alertas_saldo.enviar', $r->id) }}" style="display:inline">@csrf<button class="btn secundario">Enviar ahora</button></form>
                    <form method="POST" action="{{ route('alertas_saldo.estado', $r->id) }}" style="display:inline">@csrf<input type="hidden" name="motivo" value="Cambio desde el listado"><button class="btn secundario">{{ $r->estaEn('activa') ? 'Pausar' : 'Activar' }}</button></form>
                @endif</td></tr>
    @empty
        <tr><td colspan="7">Todavía no hay alertas. @if($gestiona)<a href="{{ route('alertas_saldo.create') }}">Crear la primera</a>.@endif</td></tr>
    @endforelse
    </tbody></table></div>
@endsection
