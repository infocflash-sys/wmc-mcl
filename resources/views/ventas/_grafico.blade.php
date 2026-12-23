{{-- VENTAS: barras por periodo (dia o mes) apiladas por linea de negocio. Solo CSS; cada barra lleva su total escrito, no solo color. --}}
@php
    $maximo = max(1, (float) $serie->max('total'));
    $dia = $gran === 'dia';
    $corto = fn ($v) => $v >= 100000 ? number_format($v / 1000, 0, ',', '.') . ' mil' : ($v >= 1000 ? number_format($v / 1000, 1, ',', '.') . ' mil' : number_format($v, 0, ',', '.'));
@endphp
<div class="tarjeta">
    <h2>Ventas por {{ $dia ? 'día' : 'mes' }}</h2>
    @if($serie->isEmpty())
        <p class="suave">No hay ventas emitidas en el período elegido.</p>
    @else
        <div class="meses-ventas {{ $dia ? 'por-dia' : '' }}" style="--cols: {{ $serie->count() }}">
            @foreach($serie as $m)
                @php $fecha = \Carbon\Carbon::parse($m['periodo'] . ($dia ? '' : '-01')); @endphp
                <div class="col">
                    <div class="v">{{ $m['total'] > 0 ? $corto($m['total']) : '—' }}</div>
                    <div class="pila" title="{{ $m['periodo'] . ': USD ' . number_format($m['total'], 0, ',', '.') }}">
                        @foreach($m['por_linea'] as $clave => $valor)@if($valor > 0)<span class="lv-{{ $clave }}" style="height: {{ $valor / $maximo * 100 }}%" title="{{ $fuentes[$clave]['etiqueta'] . ': USD ' . number_format($valor, 0, ',', '.') }}"></span>@endif @endforeach
                    </div>
                    <div class="mes">{{ $dia ? $fecha->format('d') : $fecha->locale('es')->isoFormat('MMM') }}<small>{{ $dia ? $fecha->locale('es')->isoFormat('MMM') : $fecha->format('y') }}</small></div>
                </div>
            @endforeach
        </div>
        <div class="leyenda">@foreach($fuentes as $k => $fu)<div><i class="lv-{{ $k }}"></i>{{ $fu['etiqueta'] }}</div>@endforeach</div>
    @endif
</div>
