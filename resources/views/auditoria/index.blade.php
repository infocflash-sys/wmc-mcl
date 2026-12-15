{{-- Pantalla de auditoria: filtros y tabla legible (quien, que hizo, sobre que, antes/despues, motivo y origen). --}}
@extends('layouts.app')
@section('titulo', 'Auditoría')
@php
    /* Nombre legible de cada evento; los que no figuran se muestran tal cual. */
    $nombres = [
        'crear' => 'Alta', 'modificar' => 'Modificación', 'cambio_estado' => 'Cambio de estado', 'login' => 'Ingreso', 'logout' => 'Salida',
        'login_fallido' => 'Ingreso fallido', 'login_bloqueado' => 'Ingreso bloqueado', 'login_captcha_incorrecto' => 'Captcha incorrecto', 'bot_detectado' => 'Robot detectado',
        'acceso_denegado' => 'Acceso denegado', 'cambio_clave' => 'Cambio de clave', 'reset_clave' => 'Reseteo de clave', 'asignar_rol' => 'Rol asignado', 'quitar_rol' => 'Rol quitado',
        'otorgar_permiso' => 'Permiso otorgado', 'retirar_permiso' => 'Permiso retirado', 'estado_creado' => 'Estado creado', 'estado_modificado' => 'Estado modificado',
        'estado_activado' => 'Estado activado', 'estado_desactivado' => 'Estado desactivado', 'transicion_habilitada' => 'Transición habilitada', 'numeracion_modificada' => 'Numeración modificada',
        'recuperacion_clave_solicitada' => 'Recuperación de clave pedida', 'clave_restablecida' => 'Clave restablecida',
    ];
    $tono = fn ($e) => in_array($e, ['login_fallido', 'login_bloqueado', 'login_captcha_incorrecto', 'bot_detectado', 'acceso_denegado']) ? 'cancelado'
        : (in_array($e, ['crear', 'asignar_rol', 'otorgar_permiso', 'login']) ? 'activo' : (str_contains($e, 'estado') ? 'en_proceso' : 'borrador'));
    $texto = fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (is_bool($v) ? ($v ? 'sí' : 'no') : ($v === null || $v === '' ? '—' : (string) $v));
@endphp

@section('contenido')
    <div class="cabecera"><div><h1>Auditoría de movimientos</h1><div class="sub">Quién hizo qué, cuándo y desde dónde. Es un registro que solo se agrega: no se modifica ni se borra.</div></div></div>

    <form method="GET" class="tarjeta">
        <div class="fila">
            <div><label>Acción</label>
                <select name="evento"><option value="">Todas</option>@foreach($eventos as $e)<option value="{{ $e }}" @selected(($filtros['evento'] ?? '') === $e)>{{ $nombres[$e] ?? $e }}</option>@endforeach</select></div>
            <div><label>Tabla / elemento</label><input type="text" name="entidad" value="{{ $filtros['entidad'] ?? '' }}" placeholder="aereo_guias, usuarios, roles…"></div>
            <div><label>Usuario (correo)</label><input type="text" name="usuario" value="{{ $filtros['usuario'] ?? '' }}"></div>
            <div><label>Desde</label><input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}"></div>
            <div><label>Hasta</label><input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}"></div>
            <div><button class="btn" type="submit">Filtrar</button></div>
        </div>
    </form>

    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Cuándo (UTC)</th><th>Quién</th><th>Qué hizo</th><th>Sobre</th><th>Detalle (antes → después)</th><th>Motivo y origen</th></tr></thead>
            <tbody>
            @forelse($registros as $r)
                @php $antes = $r->valores_anteriores ?? []; $despues = $r->valores_nuevos ?? []; $campos = array_values(array_unique(array_merge(array_keys($antes), array_keys($despues)))); @endphp
                <tr>
                    <td style="white-space:nowrap">{{ $r->created_at->format('d/m/Y') }}<div class="suave">{{ $r->created_at->format('H:i:s') }}</div></td>
                    <td>@if($r->usuario_nombre)<strong>{{ $r->usuario_nombre }}</strong><div class="suave">{{ $r->usuario_email }}</div>@else<span class="suave">{{ $r->usuario_email ?? 'sistema / anónimo' }}</span>@endif</td>
                    <td><span class="etiqueta {{ $tono($r->evento) }}">{{ $nombres[$r->evento] ?? $r->evento }}</span></td>
                    <td>@if($r->entidad_id)<a href="{{ route('auditoria.registro', [$r->entidad, $r->entidad_id]) }}" title="Ver todo el historial de este registro"><span class="mono">{{ $r->entidad }} #{{ $r->entidad_id }}</span></a>@else<span class="mono">{{ $r->entidad }}</span>@endif</td>
                    <td>
                        @if($r->evento === 'crear')
                            <details><summary class="suave">{{ count($despues) }} campos cargados</summary>
                                <div style="font-size:12.5px">@foreach($despues as $k => $v)<div><span class="suave">{{ $k }}:</span> {{ $texto($v) }}</div>@endforeach</div></details>
                        @elseif($campos)
                            @foreach($campos as $k)<div style="font-size:12.5px"><span class="suave">{{ $k }}:</span> {{ array_key_exists($k, $antes) ? $texto($antes[$k]) : '—' }} <strong>→</strong> {{ array_key_exists($k, $despues) ? $texto($despues[$k]) : '—' }}</div>@endforeach
                        @else<span class="suave">—</span>@endif
                    </td>
                    <td style="font-size:12.5px">{{ $r->motivo }}<div class="suave">{{ $r->direccion_ip }}@if($r->ruta) · {{ $r->ruta }}@endif</div></td>
                </tr>
            @empty
                <tr><td colspan="6" class="vacio">Sin movimientos para esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $registros->links() }}
    </div>
@endsection
