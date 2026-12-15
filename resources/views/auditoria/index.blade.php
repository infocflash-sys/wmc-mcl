@extends('layouts.app')
@section('titulo', 'Auditoría')

@section('contenido')
    <h1>Auditoría de movimientos</h1>

    <form method="GET" class="tarjeta">
        <div class="fila">
            <div><label>Evento</label><input type="text" name="evento" value="{{ $filtros['evento'] ?? '' }}" placeholder="login, crear, cambio_estado…"></div>
            <div><label>Entidad</label><input type="text" name="entidad" value="{{ $filtros['entidad'] ?? '' }}" placeholder="usuarios, roles…"></div>
            <div><label>Usuario (correo)</label><input type="text" name="usuario" value="{{ $filtros['usuario'] ?? '' }}"></div>
            <div><label>Desde</label><input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}"></div>
            <div><label>Hasta</label><input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}"></div>
            <div><button class="btn" type="submit">Filtrar</button></div>
        </div>
    </form>

    <div class="tarjeta">
        <table>
            <thead><tr><th>Fecha (UTC)</th><th>Usuario</th><th>Evento</th><th>Elemento</th><th>Antes → Después</th><th>Motivo / IP</th></tr></thead>
            <tbody>
            @forelse($registros as $r)
                <tr>
                    <td>{{ $r->created_at->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $r->usuario_email ?? 'sistema / anónimo' }}</td>
                    <td><code>{{ $r->evento }}</code></td>
                    <td>@if($r->entidad_id)<a href="{{ route('auditoria.registro', [$r->entidad, $r->entidad_id]) }}" title="Ver todo el historial de este registro">{{ $r->entidad }} #{{ $r->entidad_id }}</a>@else{{ $r->entidad }}@endif</td>
                    <td>
                        @if($r->valores_anteriores)<pre>{{ json_encode($r->valores_anteriores, JSON_UNESCAPED_UNICODE) }}</pre>@endif
                        @if($r->valores_nuevos)<pre>{{ json_encode($r->valores_nuevos, JSON_UNESCAPED_UNICODE) }}</pre>@endif
                    </td>
                    <td>{{ $r->motivo }}<div style="color:var(--suave)">{{ $r->direccion_ip }}</div></td>
                </tr>
            @empty
                <tr><td colspan="6">Sin movimientos para esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $registros->links() }}
    </div>
@endsection
