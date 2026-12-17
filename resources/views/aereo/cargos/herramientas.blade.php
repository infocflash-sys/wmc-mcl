{{-- Herramientas de cargos: cargo manual (por AWB o por vuelo/referencia) y recuperacion de faltantes de una guia despachada. --}}
<div class="grilla">
    @if(auth()->user()->tienePermiso('aereo.cargos.crear_manual'))
        <form method="POST" action="{{ route('aereo.cargos.manual') }}" class="tarjeta">@csrf
            <h2>Cargo manual</h2>
            <div class="fila">
                <div><label>Concepto</label><select name="concepto_id" required>@foreach($conceptos as $k)<option value="{{ $k->id }}">{{ $k->nombre }}</option>@endforeach</select></div>
                <div><label>AWB (o vuelo/referencia)</label><input name="awb" placeholder="AWB de la guía" maxlength="20"></div>
                <div><label>Cliente (si no hay AWB)</label><select name="cliente_id"><option value="">—</option>@foreach($clientes as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach</select></div>
                <div><label>Referencia</label><input name="referencia" maxlength="60"></div>
                <div><label>Cantidad</label><input name="cantidad" type="number" step="0.001" min="0.001" required></div>
                <div><label>Tarifa</label><input name="tarifa" type="number" step="0.0001" min="0" required></div>
            </div>
            <button class="boton">Agregar cargo</button>
        </form>
    @endif
    @if(auth()->user()->tienePermiso('aereo.cargos.recuperar'))
        <form method="POST" action="{{ route('aereo.cargos.recuperar') }}" class="tarjeta">@csrf
            <h2>Recuperar cargos faltantes</h2>
            <div class="sub">Genera los cargos de una guía ya despachada que no los tenía.</div>
            <div class="fila"><div><label>AWB</label><input name="awb" required maxlength="20"></div><div><button class="boton">Recuperar</button></div></div>
        </form>
    @endif
</div>
