@extends('layouts.app')
@section('titulo', 'Panel')

@section('contenido')
    <div class="cabecera">
        <div><h1>Hola, {{ auth()->user()->nombre }}</h1><div class="sub">Regla del sistema: nada se borra; todo cambia de estado y queda en la auditoría.</div></div>
    </div>

    @if($aereo)
        <div class="grilla g4" style="margin-bottom:16px">
            <a class="kpi" href="{{ route('aereo.vuelos.index') }}"><div class="n">{{ $aereo['vuelosOperativos'] }}</div><div class="t">Vuelos operativos</div></a>
            <a class="kpi" href="{{ route('aereo.bookings.index') }}"><div class="n">{{ $aereo['bookingsAbiertos'] }}</div><div class="t">Bookings abiertos</div></a>
            <a class="kpi" href="{{ route('aereo.guias.index') }}"><div class="n">{{ $aereo['guiasPendientes'] }}</div><div class="t">Guías sin despachar</div></a>
            <a class="kpi" href="{{ route('aereo.guias.index', ['estado' => 'pendiente']) }}"><div class="n">{{ $aereo['guiasPorRecibir'] }}</div><div class="t">Guías por recibir</div></a>
            <a class="kpi" href="{{ route('aereo.recepciones.index') }}"><div class="n">{{ $aereo['recepcionesEnCurso'] }}</div><div class="t">Recepciones en curso</div></a>
            <div class="kpi"><div class="n">{{ $aereo['bultosHoy'] }}</div><div class="t">Bultos recibidos hoy</div></div>
            <div class="kpi {{ $aereo['cortesVencidos']->isNotEmpty() ? 'alerta' : '' }}"><div class="n">{{ $aereo['cortesVencidos']->count() }}</div><div class="t">Cortes vencidos</div></div>
            <div class="kpi {{ $aereo['recepcionesForzadas']->isNotEmpty() ? 'alerta' : '' }}"><div class="n">{{ $aereo['recepcionesForzadas']->count() }}</div><div class="t">Recepciones forzadas (últ.)</div></div>
        </div>

        <div class="grilla g-lateral">
            <div class="tarjeta">
                <h2>Próximos vuelos</h2>
                <div class="tabla-wrap"><table>
                    <thead><tr><th>Vuelo</th><th>Ruta</th><th>Salida (local origen)</th><th>Bookings</th><th>Estado</th></tr></thead>
                    <tbody>
                    @forelse($aereo['proximos'] as $v)
                        <tr>
                            <td><a href="{{ route('aereo.vuelos.show', $v->id) }}"><strong>{{ $v->numero_vuelo }}</strong></a><div class="suave">{{ $v->aerolinea->nombre }}</div></td>
                            <td>{{ $v->origen->codigo_iata }} → {{ $v->destino->codigo_iata }}</td>
                            <td>{{ $v->salidaLocal()->format('d/m/Y H:i') }}</td>
                            <td>{{ $v->bookings_count }}</td>
                            <td><span class="etiqueta {{ $v->estado->codigo }}">{{ $v->estado->nombre }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="vacio">No hay vuelos próximos.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>

            <div>
                <div class="tarjeta">
                    <h2>Requieren atención</h2>
                    @forelse($aereo['cortesVencidos'] as $v)
                        <div class="aviso atencion">Corte vencido: <a href="{{ route('aereo.vuelos.show', $v->id) }}">{{ $v->numero_vuelo }}</a> ({{ $v->origen->codigo_iata }}, {{ $v->corteLocal()->format('d/m H:i') }})</div>
                    @empty
                    @endforelse
                    @foreach($aereo['recepcionesForzadas'] as $r)
                        <div class="aviso atencion">Recepción forzada: <a href="{{ route('aereo.recepciones.show', $r->id) }}">guía {{ $r->guia->awb_normalizado }}</a></div>
                    @endforeach
                    @if($aereo['cortesVencidos']->isEmpty() && $aereo['recepcionesForzadas']->isEmpty())
                        <p class="suave">Nada pendiente de atención.</p>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div class="tarjeta"><p>No tiene módulos operativos asignados. Pida a un administrador que le asigne un rol.</p></div>
    @endif
@endsection
