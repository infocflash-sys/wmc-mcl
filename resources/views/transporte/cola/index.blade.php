{{-- Transporte: cola de choferes. Cada aviso dura 3 horas y vence solo; se puede vincular a una orden de entrega. --}}
@extends('layouts.app')
@php $opera = auth()->user()->tienePermiso('transporte.cola.operar'); @endphp
@section('titulo', 'Cola de choferes')

@section('contenido')
    <div class="cabecera"><div><h1>Cola de choferes</h1><div class="sub">El chofer se anuncia al llegar; el aviso vence solo a las 3 horas. No se guarda el documento ni la licencia del chofer.</div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if($opera)
        <form method="POST" action="{{ route('transporte.cola.store') }}" class="tarjeta fila">@csrf
            <div><label>Proveedor</label><select name="proveedor_id"><option value="">—</option>@foreach($proveedores as $p)<option value="{{ $p->id }}">{{ $p->nombre }}</option>@endforeach</select></div>
            <div><label>Chofer (opcional)</label><input name="chofer_nombre" maxlength="80"></div><div><button class="boton">Anunciar chofer</button></div></form>
    @endif
    <form method="GET" class="tarjeta fila"><div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach(['esperando', 'vinculada', 'vencida'] as $e)<option @selected(request('estado') === $e)>{{ $e }}</option>@endforeach</select></div><div><button class="boton">Filtrar</button></div></form>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>Anunciado</th><th>Vence</th><th>Proveedor</th><th>Orden de entrega</th><th>Estado</th>@if($opera)<th></th>@endif</tr></thead><tbody>
        @forelse($avisos as $a)
            <tr><td>{{ $a->anunciado_en }}</td><td>{{ $a->vence_en }}</td><td>{{ $a->proveedor?->nombre ?? '—' }}</td><td>{{ $a->orden_entrega_id ?? '—' }}</td><td>{{ $a->estado->nombre }}</td>
                @if($opera)<td>@if($a->estaEn('esperando'))<form method="POST" action="{{ route('transporte.cola.vincular', $a->id) }}" class="fila">@csrf<input type="number" name="orden_entrega_id" placeholder="ID de la orden" required><button class="boton secundario">Vincular</button></form>@endif</td>@endif</tr>
        @empty<tr><td colspan="6">No hay avisos.</td></tr>@endforelse
    </tbody></table>{{ $avisos->links() }}</div>
@endsection
