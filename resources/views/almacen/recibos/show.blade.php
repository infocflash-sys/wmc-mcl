{{-- Ficha de un recibo de almacen: datos, lineas de embalaje, SKU, alta de lineas y cancelacion. --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('almacen.recibos.crear'); $abierto = $r->estaEn('recibido') || $r->estaEn('reservado'); @endphp
@section('titulo', $r->numero)

@section('contenido')
    <div class="cabecera"><div><h1>{{ $r->numero }}</h1><div class="sub">{{ $r->cliente->nombre }} · {{ $tipos[$r->tipo_carga] ?? $r->tipo_carga }} · {{ $r->estado->nombre }} · PO {{ $r->po_numero ?: '—' }}{{ $r->contenedor_numero ? ' · contenedor ' . $r->contenedor_numero : '' }}</div></div></div>
    <div class="tarjeta">Totales: <b>{{ $r->total_cantidad ?? 0 }}</b> bultos · <b>{{ number_format($r->total_cbm, 3, ',', '.') }}</b> CBM · <b>{{ number_format($r->total_peso_kg, 1, ',', '.') }}</b> kg{{ $r->piezas_declaradas !== null ? ' · declaradas ' . $r->piezas_declaradas : '' }}
        @if($r->motivo_cancelacion)<div class="sub">Cancelado: {{ $r->motivo_cancelacion }}</div>@endif</div>
    <div class="tarjeta tabla-wrap">
        <h2>Líneas de embalaje ({{ $lineas->count() }})</h2>
        <table>
            <thead><tr><th>#</th><th>Embalaje</th><th>Cant.</th><th>Medidas (cm)</th><th>CBM</th><th>Kg</th><th>Ubicación</th><th>DG / litio</th></tr></thead>
            <tbody>@forelse($lineas as $l)<tr><td>{{ $l->orden }}</td><td>{{ $l->embalaje }}</td><td>{{ $l->cantidad }}</td><td>{{ $l->largo_cm }} × {{ $l->ancho_cm }} × {{ $l->alto_cm }}</td><td>{{ $l->cbm }}</td><td>{{ $l->peso_kg }}</td><td>{{ $l->ubicacion }}</td><td>{{ $l->mercancia_peligrosa ? 'DG ' : '' }}{{ $l->baterias_litio ? 'Litio' : '' }}</td></tr>@empty<tr><td colspan="8">Sin líneas.</td></tr>@endforelse</tbody>
        </table>
    </div>
    @if($skus->count())<div class="tarjeta tabla-wrap"><h2>SKU ({{ $skus->count() }})</h2><table><thead><tr><th>SKU</th><th>VIN</th><th>Case pack</th><th>Recibido</th></tr></thead><tbody>@foreach($skus as $s)<tr><td>{{ $s->sku }}</td><td>{{ $s->vin }}</td><td>{{ $s->case_pack }}</td><td>{{ $s->cantidad_recibida }}</td></tr>@endforeach</tbody></table></div>@endif
    @if($puede && $abierto)
        <form method="POST" action="{{ route('almacen.recibos.linea', $r->id) }}" class="tarjeta fila">
            @csrf<h2>Agregar línea</h2>
            <div><label>Embalaje</label><input name="embalaje" maxlength="30" placeholder="SKID, BOX..."></div>
            <div><label>Cantidad</label><input type="number" name="cantidad" min="1" value="1" required></div>
            <div><label>Largo</label><input type="number" step="0.01" name="largo_cm"></div><div><label>Ancho</label><input type="number" step="0.01" name="ancho_cm"></div><div><label>Alto</label><input type="number" step="0.01" name="alto_cm"></div>
            <div><label>Peso</label><input type="number" step="0.001" name="peso_kg"></div><div><label>Unidad de peso</label><select name="unidad_peso"><option value="kg">kg</option><option value="lb">lb (se convierte a kg)</option></select></div><div><label>Unidad de medidas</label><select name="unidad_medida"><option value="cm">cm</option><option value="in">in (se convierte a cm)</option></select></div><div><label>Ubicación</label><input name="ubicacion" maxlength="60"></div>
            <div><label><input type="checkbox" name="mercancia_peligrosa" value="1"> DG</label> <label><input type="checkbox" name="baterias_litio" value="1"> Litio</label></div>
            <div><button class="boton">Agregar</button></div>
        </form>
    @endif
    @if(auth()->user()->tienePermiso('almacen.recibos.cancelar') && $abierto)
        <form method="POST" action="{{ route('almacen.recibos.cancelar', $r->id) }}" class="tarjeta fila">@csrf<div><label>Motivo de cancelación</label><input name="motivo" required minlength="5"></div><div><button class="boton secundario">Cancelar recibo</button></div></form>
    @endif
    @include('correcciones._enlace', ['entidad' => 'recibo', 'id' => $r->id])
@endsection
