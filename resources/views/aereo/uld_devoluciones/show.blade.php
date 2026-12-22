{{-- Ficha de una devolucion de ULD con su lista y anulacion por motivo. --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('aereo.uld_devoluciones.modificar'); @endphp
@section('titulo', 'Devolución de ULD')

@section('contenido')
    <div class="cabecera"><div><h1>Devolución del {{ $d->devuelta_en->format('d/m/Y H:i') }}</h1><div class="sub">{{ $d->estado->nombre }} · recibió {{ $d->recibido_por ?: '—' }} · {{ $d->destino ?: '—' }} · declaradas {{ $d->total_declarado ?? '—' }} · cargadas {{ $d->ulds->count() }}{{ $d->comprobante_nombre ? ' · comprobante ' . $d->comprobante_nombre : '' }}</div></div></div>
    <div class="tarjeta">
        <h2>ULD</h2>
        {{-- Cada ULD de la devolucion; si se cargo a mano se agrega la aerolinea duena, el cliente y el AWB. --}}
        @foreach($d->ulds as $u)
            <div>{{ $u->uld_numero }}{{ $u->uld_id ? ' (armada en el sistema)' : '' }}
                @foreach($u->entradasManuales as $em)
                    · cargada a mano{{ $em->aerolinea ? ' · aerolínea ' . $em->aerolinea : '' }}{{ $em->cliente_nombre ? ' · cliente ' . $em->cliente_nombre : '' }}{{ $em->awb ? ' · AWB ' . $em->awb : '' }}
                @endforeach
            </div>
        @endforeach
    </div>
    @if($puede && $d->estaEn('vigente'))
        <form method="POST" action="{{ route('aereo.uld_devoluciones.anular', $d->id) }}" class="tarjeta fila">@csrf<div><label>Motivo de anulación</label><input name="motivo" required minlength="5"></div><div><button class="boton secundario">Anular</button></div></form>
    @endif
    @include('correcciones._enlace', ['entidad' => 'uld_devolucion', 'id' => $d->id])
@endsection
