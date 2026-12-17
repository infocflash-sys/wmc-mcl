{{-- Alertas de almacenaje: registro de avisos por recibo, reglas de tramos y corridas del proceso. --}}
@extends('layouts.app')
@php $configura = auth()->user()->tienePermiso('almacen.alertas.configurar'); @endphp
@section('titulo', 'Alertas de almacenaje')

@section('contenido')
    <div class="cabecera"><div><h1>Alertas de almacenaje</h1><div class="sub">Avisos al cliente cuando su carga lleva días en la bodega (tramos distintos para carga local y bajo aduana).</div></div></div>
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    <div class="aviso atencion"><strong>Envío automático no activo.</strong> Esta pantalla muestra lo que MCL ya avisó (109 alertas migradas). El cálculo y el envío nuevos esperan la integración de correo y la confirmación de desde qué fecha cuenta MCL los días: en los datos, el tramo de 12 días salió a una mediana de 8,9 días desde el alta del recibo y el de 5 días a 0,8, así que la fecha base no es el alta.</div>

    <div class="tarjeta tabla-wrap">
        <h2>Reglas</h2>
        <table><thead><tr><th>Alcance</th><th>Tramos bond (días)</th><th>Tramos local (días)</th><th>Hora</th><th>Habilitada</th><th>Prueba</th>@if($configura)<th></th>@endif</tr></thead><tbody>
        @foreach($reglas as $r)
            <tr><form method="POST" action="{{ route('almacen.alertas.regla', $r->id) }}">@csrf
                <td>{{ $r->cliente?->nombre ?? 'General' }}</td>
                @if($configura)
                    <td><input name="dias_bond" value="{{ $r->dias_bond }}" size="8"></td><td><input name="dias_loc" value="{{ $r->dias_loc }}" size="8"></td><td><input name="hora_envio" value="{{ $r->hora_envio }}" size="3"></td>
                    <td><input type="checkbox" name="habilitada" value="1" @checked($r->habilitada)></td><td><input type="checkbox" name="modo_prueba" value="1" @checked($r->modo_prueba)></td><td><button class="boton">Guardar</button></td>
                @else
                    <td>{{ $r->dias_bond ?: '—' }}</td><td>{{ $r->dias_loc ?: '—' }}</td><td>{{ $r->hora_envio !== null ? $r->hora_envio . ' h ' . $r->zona_horaria : '—' }}</td><td>{{ $r->habilitada ? 'Sí' : 'No' }}</td><td>{{ $r->modo_prueba ? 'Sí' : 'No' }}</td>
                @endif
            </form></tr>
        @endforeach
        </tbody></table>
    </div>

    <form method="GET" class="tarjeta fila">
        <div><label>Cliente</label><input name="cliente" value="{{ request('cliente') }}"></div><div><label>WR o PO</label><input name="q" value="{{ request('q') }}"></div>
        <div><label>País</label><input name="pais" value="{{ request('pais') }}" size="5"></div><div><label>Tramo (días)</label><input name="tramo" value="{{ request('tramo') }}" size="4"></div>
        <div><button class="boton">Filtrar</button></div>
    </form>
    <div class="tarjeta tabla-wrap">
        <h2>Alertas enviadas</h2>
        <table><thead><tr><th>Recibo (WR)</th><th>PO</th><th>Cliente</th><th>País</th><th>Tramos</th><th>Envíos</th><th>Destinatarios</th><th>Primer envío</th><th>Último envío</th></tr></thead><tbody>
        @forelse($alertas as $a)
            <tr><td><a href="{{ route('almacen.recibos.show', $a->recibo_id) }}">{{ $a->recibo->numero }}</a></td><td>{{ $a->po_numero }}</td><td>{{ $a->cliente->nombre }}</td><td>{{ $a->pais }}</td><td>{{ $a->tramos_enviados }}</td><td>{{ $a->cantidad_envios }}</td><td>{{ $a->destinatarios_cantidad }}</td><td>{{ $a->primer_envio_en?->format('d/m/Y H:i') }}</td><td>{{ $a->ultimo_envio_en?->format('d/m/Y H:i') }}</td></tr>
        @empty
            <tr><td colspan="9">No hay alertas con ese filtro.</td></tr>
        @endforelse
        </tbody></table>
        {{ $alertas->links() }}
    </div>

    <div class="tarjeta tabla-wrap">
        <h2>Corridas del proceso</h2>
        <table><thead><tr><th>Solicitada</th><th>Por</th><th>Ensayo</th><th>Modo prueba</th><th>Alertas</th><th>Estado</th><th>Error</th></tr></thead><tbody>
        @forelse($corridas as $c)
            <tr><td>{{ $c->solicitada_en?->format('d/m/Y H:i') }}</td><td>{{ $c->solicitada_por }}</td><td>{{ $c->ensayo ? 'Sí' : 'No' }}</td><td>{{ $c->modo_prueba ? 'Sí' : 'No' }}</td><td>{{ $c->alertas_cantidad ?? '—' }}</td><td>{{ $c->estado->nombre }}</td><td>{{ \Illuminate\Support\Str::limit($c->error, 80) }}</td></tr>
        @empty
            <tr><td colspan="7">Sin corridas.</td></tr>
        @endforelse
        </tbody></table>
    </div>
@endsection
