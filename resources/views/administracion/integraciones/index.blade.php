{{-- Administracion: cola de integraciones con problemas (reintentando / resolucion manual) y su cierre con motivo. --}}
@extends('layouts.app')
@section('titulo', 'Cola de integraciones')

@section('contenido')
    <div class="cabecera"><div><h1>Cola de integraciones</h1><div class="sub">Lo que falló al hablar con otros sistemas: se reintenta solo con espera creciente y, agotados los intentos, pasa a resolución manual.</div></div></div>
    <div class="tarjeta fila">@foreach(['reintentando' => 'Reintentando', 'manual' => 'Resolución manual', 'resuelta' => 'Resueltas', 'descartada' => 'Descartadas'] as $c => $n)<div><b>{{ $n }}</b><br>{{ $resumen[$c] ?? 0 }}</div>@endforeach</div>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>Integración</th><th>Referencia</th><th>Intentos</th><th>Próximo</th><th>Último error</th><th>Estado</th><th></th></tr></thead><tbody>
        @forelse($tareas as $t)
            <tr><td>{{ $t->integracion }}</td><td>{{ $t->referencia }}</td><td>{{ $t->intentos }}/{{ $t->max_intentos }}</td><td>{{ $t->proximo_intento_en?->format('d/m H:i') }}</td><td>{{ \Illuminate\Support\Str::limit($t->ultimo_error, 80) }}</td><td>{{ $t->estado->nombre }}</td>
            <td>@if(in_array($t->estado->codigo, ['reintentando', 'manual']) && auth()->user()->tienePermiso('administracion.integraciones.resolver'))
                <form method="POST" action="{{ route('administracion.integraciones.cerrar', $t->id) }}">@csrf<select name="como"><option value="resuelta">Resuelta</option><option value="descartada">Descartar</option></select> <input name="motivo" placeholder="Motivo" required minlength="5"> <button class="btn" type="submit">Cerrar</button></form>
            @endif</td></tr>
        @empty
            <tr><td colspan="7">No hay tareas con problemas.</td></tr>
        @endforelse
    </tbody></table></div>
@endsection
