{{-- VENTAS: barras mensuales apiladas por linea de negocio (solo CSS; cada barra lleva su total escrito, no solo color). --}}
@php $maximo = max(1, (float) $r['meses']->max('total')); @endphp
<div class="tarjeta">
    <h2>Ventas por mes</h2>
    @if($r['meses']->isEmpty())
        <p class="suave">No hay ventas emitidas en el período elegido.</p>
    @else
        <div class="meses-ventas" style="--cols: {{ $r['meses']->count() }}">
            @foreach($r['meses'] as $m)
                <div class="col">
                    <div class="v">{{ $m['total'] > 0 ? number_format($m['total'] / 1000, 0, ',', '.') . ' mil' : '—' }}</div>
                    <div class="pila" title="{{ $m['mes'] . ': USD ' . number_format($m['total'], 0, ',', '.') }}">
                        @foreach($m['por_linea'] as $clave => $valor)@if($valor > 0)<span class="lv-{{ $clave }}" style="height: {{ $valor / $maximo * 100 }}%" title="{{ $fuentes[$clave]['etiqueta'] . ': USD ' . number_format($valor, 0, ',', '.') }}"></span>@endif @endforeach
                    </div>
                    <div class="mes">{{ \Carbon\Carbon::createFromFormat('Y-m', $m['mes'])->locale('es')->isoFormat('MMM') }}<small>{{ substr($m['mes'], 2, 2) }}</small></div>
                </div>
            @endforeach
        </div>
        <div class="leyenda">@foreach($fuentes as $k => $f)<div><i class="lv-{{ $k }}"></i>{{ $f['etiqueta'] }}</div>@endforeach</div>
    @endif
</div>
