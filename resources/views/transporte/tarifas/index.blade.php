{{-- Transporte: proveedores con sus alias y tarifas con vigencia y valores; alta de tarifa nueva (cierra la vigente). --}}
@extends('layouts.app')
@php $gestiona = auth()->user()->tienePermiso('transporte.tarifas.gestionar'); @endphp
@section('titulo', 'Proveedores y tarifas de transporte')

@section('contenido')
    <div class="cabecera"><div><h1>Proveedores y tarifas de transporte</h1><div class="sub">Una tarifa nueva cierra la vigente del proveedor; el historial queda.</div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    <div class="tarjeta tabla-wrap"><h2>Proveedores</h2><table><thead><tr><th>Código</th><th>Nombre</th><th>Cobra</th><th>Retiro por defecto</th><th>Se lo nombra como</th></tr></thead><tbody>
        @foreach($proveedores as $p)<tr><td>{{ $p->codigo }}</td><td>{{ $p->nombre }}</td><td>{{ $p->cobra ? 'Sí' : 'No' }}</td><td>{{ $p->retiro_por_defecto ? 'Sí' : '' }}</td><td>{{ $p->alias->pluck('alias')->implode(', ') }}</td></tr>@endforeach
    </tbody></table></div>
    <div class="tarjeta tabla-wrap"><h2>Tarifas</h2><table><thead><tr><th>Tarifa</th><th>Modo</th><th>Vigente</th><th>Valores</th></tr></thead><tbody>
        @foreach($tarifas as $t)<tr><td>{{ $t->codigo }}</td><td>{{ $t->modo }}</td><td>{{ $t->vigente_desde->format('d/m/Y') }} → {{ $t->vigente_hasta?->format('d/m/Y') ?? 'vigente' }}</td><td>{{ $t->reglas->map(fn ($r) => $r->clave . ' = ' . (float) $r->valor)->implode(' · ') }}</td></tr>@endforeach
    </tbody></table></div>
    @if($gestiona)
        <form method="POST" action="{{ route('transporte.tarifas.store') }}" class="tarjeta">@csrf<h2>Tarifa nueva</h2>
            <div class="fila"><div><label>Proveedor</label><select name="proveedor_id">@foreach($proveedores->where('cobra', true) as $p)<option value="{{ $p->id }}">{{ $p->nombre }}</option>@endforeach</select></div>
                <div><label>Modo</label><select name="modo"><option value="viaje">Por viaje</option><option value="semanal">Semanal</option></select></div><div><label>Vigente desde</label><input type="date" name="vigente_desde" required></div></div>
            <label>Valores (uno por renglón: clave=valor)</label><textarea name="reglas" rows="4" required placeholder="bup=35&#10;loose_kg=0.025&#10;minimo_viaje=80"></textarea>
            <div><label>Nota</label><input name="nota" maxlength="255"></div><div><button class="boton">Cargar tarifa</button></div></form>
    @endif
@endsection
