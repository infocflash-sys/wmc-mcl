{{-- Ficha de un manifiesto: totales, archivo original, splits y bolsas. --}}
@extends('layouts.app')
@php $usuario = auth()->user(); @endphp
@section('titulo', 'Manifiesto ' . $m->guia->awb_normalizado)

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.manifiestos.index') }}">Manifiestos</a> / {{ $m->guia->awb_normalizado }} v{{ $m->version }}</div>
    <div class="cabecera">
        <div>
            <h1><span class="mono">{{ $m->guia->awb_normalizado }}</span> v{{ $m->version }} <span class="etiqueta {{ $m->estado->codigo }}">{{ $m->estado->nombre }}</span></h1>
            <div class="sub">{{ $m->guia->booking->cliente->nombre }} · {{ $m->total_bolsas }} bolsas · {{ $m->total_paquetes }} paquetes · {{ number_format($m->total_kg, 1, ',', '.') }} kg · {{ $m->coincide_piezas ? 'coincide con las piezas declaradas' : 'NO coincide con las piezas declaradas' }}</div>
        </div>
        <div class="acciones">
            @if($m->estaEn('vigente') && $usuario->tienePermiso('aereo.splits.crear'))
                <form method="POST" action="{{ route('aereo.splits.store') }}">@csrf<input type="hidden" name="manifiesto_id" value="{{ $m->id }}"><button class="btn" type="submit">Abrir split</button></form>
            @endif
        </div>
    </div>
    @include('componentes.autoria', ['modelo' => $m])
    <div class="grilla g-lateral" style="margin-top:16px">
        <div class="tarjeta tabla-wrap">
            <h2>Bolsas</h2>
            <table>
                <thead><tr><th>Código</th><th>Paquetes</th><th>Kg</th></tr></thead>
                <tbody>@foreach($bolsas as $b)<tr><td class="mono">{{ $b->codigo }}</td><td>{{ $b->paquetes }}</td><td>{{ number_format($b->kg, 3, ',', '.') }}</td></tr>@endforeach</tbody>
            </table>
            {{ $bolsas->links() }}
        </div>
        <div>
            <div class="tarjeta">
                <h2>Archivo original</h2>
                @forelse($m->documentos as $d)<p><a href="{{ route('documentos.descargar', $d->id) }}">{{ $d->nombre_original }}</a></p>@empty<p class="suave">Sin archivo guardado.</p>@endforelse
            </div>
            <div class="tarjeta tabla-wrap">
                <h2>Splits</h2>
                <table>
                    <tbody>
                    @forelse($splits as $s)<tr><td><a href="{{ route('aereo.splits.show', $s->id) }}">Split #{{ $s->id }}</a></td><td>{{ $s->iniciado_en?->format('d/m/Y H:i') }}</td><td><span class="etiqueta {{ $s->estado->codigo }}">{{ $s->estado->nombre }}</span></td></tr>@empty<tr><td class="vacio">Sin splits.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
