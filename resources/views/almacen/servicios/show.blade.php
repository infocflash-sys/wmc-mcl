{{-- Servicios de bodega: ficha de una orden de servicio con servicios, guias, inspecciones, entregas y documentos. --}}
@extends('layouts.app')
@php
    $u = auth()->user(); $opera = $u->tienePermiso('almacen.servicios.operar'); $crea = $u->tienePermiso('almacen.servicios.crear'); $anula = $u->tienePermiso('almacen.servicios.anular');
    $abierta = ! ($orden->estaEn('anulada') || $orden->estaEn('facturada'));
@endphp
@section('titulo', 'Orden ' . $orden->numero)

@section('contenido')
    <div class="migas"><a href="{{ route('almacen.servicios.index') }}">Servicios de bodega</a> / {{ $orden->numero }}</div>
    <div class="cabecera"><div><h1>{{ $orden->numero }}</h1><div class="sub">{{ $orden->cliente->nombre }} · AWB {{ $orden->awb_numero ?: '—' }} · {{ $orden->modo_carga }} · {{ $orden->tipo_carga }} · <span class="etiqueta {{ $orden->estado->codigo }}">{{ $orden->estado->nombre }}</span></div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if($orden->motivo_anulacion)<div class="aviso atencion">Anulada: {{ $orden->motivo_anulacion }}</div>@endif

    <div class="tarjeta">
        <h2>Datos</h2>
        <p>Piezas declaradas: {{ $orden->piezas_declaradas ?? '—' }} · Peso: {{ $orden->peso_declarado_kg !== null ? (float) $orden->peso_declarado_kg . ' kg' : '—' }} · Recibo (WR): @if($orden->recibo)<a href="{{ route('almacen.recibos.show', $orden->recibo_id) }}">{{ $orden->recibo->numero }}</a>@else — @endif · Solo transporte: {{ $orden->solo_transporte ? 'sí' : 'no' }}</p>
        <p>Ingresada: {{ $orden->ingresada_en?->format('d/m/Y H:i') ?? '—' }} · Recibida: {{ $orden->recibida_en?->format('d/m/Y H:i') ?? '—' }} · Completada: {{ $orden->completada_en?->format('d/m/Y H:i') ?? '—' }} · Facturada: {{ $orden->facturada_en?->format('d/m/Y') ?? '—' }}</p>
        @if($orden->descripcion_carga || $orden->notas)<p>{{ $orden->descripcion_carga }} {{ $orden->notas }}</p>@endif
        @if($opera && $abierta)
            <form method="POST" action="{{ route('almacen.servicios.avanzar', $orden->id) }}" class="fila">@csrf
                <div><select name="estado">@foreach(['ingresada' => 'Ingresada (check in)', 'recibida' => 'Recibida', 'en_proceso' => 'En proceso', 'completada' => 'Completada'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div><div><button class="boton">Avanzar</button></div></form>
        @endif
        @if($anula && $abierta)
            <form method="POST" action="{{ route('almacen.servicios.anular', $orden->id) }}" class="fila">@csrf<div><input name="motivo" placeholder="Motivo de la anulación" required minlength="5" maxlength="255"></div><div><button class="boton secundario">Anular</button></div></form>
        @endif
    </div>

    <div class="tarjeta tabla-wrap">
        <h2>Servicios ({{ $orden->items->count() }})</h2>
        <table><thead><tr><th>Tipo</th><th>Método</th><th>Cantidad</th><th>Inicio</th><th>Fin</th><th>Entrega (DO)</th><th>Estado</th>@if($opera)<th></th>@endif</tr></thead><tbody>
        @foreach($orden->items as $i)
            <tr><td>{{ $i->tipo }}</td><td>{{ $i->metodo }}</td><td>{{ $i->cantidad }}</td><td>{{ $i->iniciado_en?->format('d/m H:i') }}</td><td>{{ $i->completado_en?->format('d/m H:i') }}</td><td>{{ $i->orden_entrega_numero }}</td><td>{{ $i->estado->nombre }}</td>
                @if($opera)<td>@if($abierta && in_array($i->estado->codigo, ['pendiente', 'en_proceso']))
                    <form method="POST" action="{{ route('almacen.servicios.item_estado', [$orden->id, $i->id]) }}">@csrf<input type="hidden" name="estado" value="completado"><button class="boton">Completar</button></form>@endif</td>@endif</tr>
        @endforeach
        </tbody></table>
        @if($crea && $abierta)
            <form method="POST" action="{{ route('almacen.servicios.item', $orden->id) }}" class="fila">@csrf
                <div><label>Servicio</label><select name="tipo">@foreach(['in_out' => 'Ingreso y egreso', 'transport' => 'Transporte', 'screening_xray' => 'Screening rayos X', 'screening_k9' => 'Screening K9', 'screening_manual' => 'Screening manual', 'dg_inspection' => 'Inspección DG', 'storage' => 'Almacenaje', 'handling_storage_fee' => 'Manejo y almacenaje', 'repack' => 'Reembalaje', 'breakdown_bup' => 'Desarmado de ULD', 'manual' => 'Manual'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div><label>Cantidad</label><input name="cantidad" maxlength="60"></div><div><label>Notas</label><input name="notas" maxlength="255"></div><div><button class="boton">Agregar servicio</button></div></form>
        @endif
    </div>

    @if($orden->awbs->isNotEmpty())
    <div class="tarjeta tabla-wrap"><h2>Guías de la orden</h2>
        <table><thead><tr><th>Clase</th><th>AWB</th><th>Referencia</th><th>Piezas</th><th>Kg</th><th>Recibido (pzas / kg)</th></tr></thead><tbody>
        @foreach($orden->awbs as $a)<tr><td>{{ $a->clase }}</td><td>{{ $a->awb_numero }}</td><td>{{ $a->referencia }}</td><td>{{ $a->piezas }}</td><td>{{ $a->peso_kg !== null ? (float) $a->peso_kg : '' }}</td><td>{{ $a->piezas_recibidas ?? '—' }} / {{ $a->peso_recibido_kg !== null ? (float) $a->peso_recibido_kg : '—' }}</td></tr>@endforeach
        </tbody></table></div>
    @endif

    <div class="tarjeta tabla-wrap"><h2>Inspecciones ({{ $orden->inspecciones->count() }})</h2>
        <table><thead><tr><th>Fecha</th><th>AWB</th><th>Método</th><th>Inspeccionadas / total</th><th>Resultado</th><th>CCSF</th><th>Inspector</th></tr></thead><tbody>
        @forelse($orden->inspecciones as $x)<tr><td>{{ $x->inspeccionada_en?->format('d/m/Y H:i') }}</td><td>{{ $x->awb_numero }}</td><td>{{ $x->metodo }}</td><td>{{ $x->piezas_inspeccionadas ?? '—' }} / {{ $x->piezas_total ?? '—' }}</td><td>{{ $x->resultado }}</td><td>{{ $x->ccsf_numero }}</td><td>{{ $x->inspector }}</td></tr>@empty<tr><td colspan="7">Sin inspecciones.</td></tr>@endforelse
        </tbody></table>
        @if($opera && $abierta)
            <form method="POST" action="{{ route('almacen.servicios.inspeccion', $orden->id) }}" class="fila">@csrf
                <div><label>AWB</label><input name="awb_numero" maxlength="40"></div><div><label>Método</label><input name="metodo" maxlength="20" size="8"></div><div><label>Inspeccionadas</label><input type="number" name="piezas_inspeccionadas" min="0" size="5"></div>
                <div><label>Total</label><input type="number" name="piezas_total" min="0" size="5"></div><div><label>Resultado</label><input name="resultado" maxlength="20" size="8"></div><div><label>CCSF</label><input name="ccsf_numero" maxlength="40" size="10"></div><div><button class="boton">Registrar</button></div></form>
        @endif
    </div>

    <div class="tarjeta tabla-wrap"><h2>Órdenes de entrega ({{ $orden->entregas->count() }})</h2>
        <table><thead><tr><th>DO</th><th>Transporte</th><th>Retiro desde</th><th>Entregar en</th><th>Piezas</th><th>Kg</th><th>Entregada</th><th>Estado</th>@if($opera)<th></th>@endif</tr></thead><tbody>
        @forelse($orden->entregas as $e)<tr><td>{{ $e->numero }}</td><td>{{ $e->empresa?->nombre }}</td><td>{{ $e->retiro_desde }}</td><td>{{ $e->entregar_en }}</td><td>{{ $e->piezas }}</td><td>{{ $e->peso_kg !== null ? (float) $e->peso_kg : '' }}</td><td>{{ $e->entregada_en?->format('d/m/Y H:i') }}</td><td>{{ $e->estado->nombre }}</td>
            @if($opera)<td>@if(! $e->estaEn('entregada'))<form method="POST" action="{{ route('almacen.servicios.entregada', [$orden->id, $e->id]) }}">@csrf<button class="boton">Marcar entregada</button></form>@endif</td>@endif</tr>@empty<tr><td colspan="9">Sin órdenes de entrega.</td></tr>@endforelse
        </tbody></table>
        @if($opera && $abierta)
            <form method="POST" action="{{ route('almacen.servicios.entrega', $orden->id) }}" class="fila">@csrf
                <div><label>Retiro desde</label><input name="retiro_desde" maxlength="120"></div><div><label>Entregar en</label><input name="entregar_en" maxlength="130"></div><div><label>Piezas</label><input type="number" name="piezas" min="0" size="5"></div><div><label>Kg</label><input type="number" step="0.001" name="peso_kg" min="0"></div><div><button class="boton">Emitir orden de entrega</button></div></form>
        @endif
    </div>

    @if($orden->documentos->isNotEmpty())
    <div class="tarjeta tabla-wrap"><h2>Documentos ({{ $orden->documentos->count() }})</h2>
        <ul>@foreach($orden->documentos as $d)<li>{{ $d->nombre_archivo }} <span class="ayuda">{{ $d->subido_en?->format('d/m/Y') }}</span></li>@endforeach</ul>
        <p class="ayuda">Los archivos de la referencia no se copian (solo su nombre y fecha).</p></div>
    @endif
    @include('correcciones._enlace', ['entidad' => 'servicio_orden', 'id' => $orden->id])
@endsection
