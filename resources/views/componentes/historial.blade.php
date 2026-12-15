{{-- Linea de tiempo de estados de un elemento. Recibe $historial (HistorialEstado con estadoNuevo/estadoAnterior). Solo lectura. --}}
<div class="tarjeta">
    <h2>Historial de estados</h2>
    <ul class="linea">
        @forelse($historial as $h)
            <li>
                <strong>{{ $h->estadoNuevo->nombre }}</strong>
                @if($h->estadoAnterior)<span class="suave"> (antes: {{ $h->estadoAnterior->nombre }})</span>@endif
                @if($h->motivo && ! auth()->user()->cliente_id)<div>{{ $h->motivo }}</div>@endif   {{-- los motivos internos no se muestran a clientes --}}
                <div class="cuando">{{ $h->created_at->format('d/m/Y H:i') }} UTC</div>
            </li>
        @empty
            <li class="suave">Sin movimientos.</li>
        @endforelse
    </ul>
</div>
