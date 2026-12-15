{{-- Parametros de configuracion agrupados por modulo: valor, por defecto, rango, estado e historial. --}}
@extends('layouts.app')
@section('titulo', 'Parámetros')
@php $puedeEditar = auth()->user()->tienePermiso('administracion.parametros.modificar'); @endphp

@section('contenido')
    <div class="cabecera"><div><h1>Parámetros del sistema</h1><div class="sub">Cada cambio exige motivo y queda auditado con el valor anterior. Si un parámetro se desactiva, rige su valor por defecto.</div></div></div>
    @error('valor')<div class="aviso error">{{ $message }}</div>@enderror

    @foreach($parametros as $modulo => $lista)
        <div class="tarjeta tabla-wrap">
            <h2>{{ ucfirst($modulo) }}</h2>
            <table>
                <thead><tr><th>Parámetro</th><th>Valor</th><th>Por defecto</th><th>Rango</th><th>Situación</th></tr></thead>
                <tbody>
                @foreach($lista as $p)
                    <tr class="{{ $p->estado->codigo === 'inactivo' ? 'anulado' : '' }}">
                        <td><strong>{{ $p->nombre }}</strong><div class="suave">{{ $p->descripcion }}</div><div class="suave mono" style="font-size:11px">{{ $p->clave }}</div>
                            @if(isset($historial[$p->id]))
                                <details style="margin-top:4px"><summary class="suave">Últimos cambios</summary>
                                    @foreach($historial[$p->id]->take(5) as $h)
                                        <div class="suave" style="font-size:12px">{{ $h->created_at->format('d/m/Y H:i') }} · {{ $h->valores_anteriores['valor'] ?? '—' }} → {{ $h->valores_nuevos['valor'] ?? '—' }} · {{ $h->motivo }}</div>
                                    @endforeach
                                </details>
                            @endif
                        </td>
                        <td>
                            @if($puedeEditar)
                                <form method="POST" action="{{ route('parametros.update', $p) }}" style="display:flex; gap:6px; flex-wrap:wrap">
                                    @csrf @method('PUT')
                                    @if($p->tipo === 'booleano')
                                        <select name="valor" style="width:90px"><option value="1" @selected($p->valor == '1')>Sí</option><option value="0" @selected($p->valor == '0')>No</option></select>
                                    @else
                                        <input type="{{ in_array($p->tipo, ['entero', 'decimal']) ? 'number' : 'text' }}" name="valor" value="{{ $p->valor }}" step="{{ $p->tipo === 'decimal' ? 'any' : '1' }}" required style="width:110px">
                                    @endif
                                    <input type="text" name="motivo" placeholder="Motivo" required style="width:150px">
                                    <button class="btn secundario chico" type="submit">Guardar</button>
                                </form>
                            @else
                                <strong>{{ $p->valor }}</strong>
                            @endif
                        </td>
                        <td>{{ $p->valor_defecto }}
                            @if($puedeEditar && $p->valor !== $p->valor_defecto)
                                <form method="POST" action="{{ route('parametros.restaurar', $p) }}" style="display:flex; gap:4px; margin-top:4px">@csrf
                                    <input type="text" name="motivo" placeholder="Motivo" required style="width:100px"><button class="btn secundario chico" type="submit">Restaurar</button></form>
                            @endif
                        </td>
                        <td>{{ $p->minimo !== null ? ($p->minimo + 0) : '—' }} a {{ $p->maximo !== null ? ($p->maximo + 0) : '—' }}</td>
                        <td>
                            <span class="etiqueta {{ $p->estado->codigo }}">{{ $p->estado->nombre }}</span>
                            @if($puedeEditar)
                                @php $a = $p->estado->codigo === 'activo' ? ['inactivo', 'Desactivar'] : ['activo', 'Activar']; @endphp
                                <form method="POST" action="{{ route('parametros.estado', $p) }}" style="display:flex; gap:4px; margin-top:4px">@csrf
                                    <input type="hidden" name="estado" value="{{ $a[0] }}"><input type="text" name="motivo" placeholder="Motivo" required style="width:100px"><button class="btn secundario chico" type="submit">{{ $a[1] }}</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
@endsection
