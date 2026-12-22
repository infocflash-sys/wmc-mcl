{{-- Carga aerea: formulario para mover la guia a otro vuelo (con motivo). Se muestra solo si la guia admite el cambio. --}}
@if(! $guia->estaEn('despachada') && ! $guia->estaEn('cancelada') && auth()->user()->tienePermiso('aereo.guias.modificar'))
<form method="POST" action="{{ route('aereo.guias.mover', $guia->id) }}" class="tarjeta fila">
    @csrf
    <label>Mover a otro vuelo
        <select name="vuelo_id" required>
            <option value="">Elegir…</option>
            @foreach($vuelosDestino as $v)<option value="{{ $v->id }}">{{ $v->numero_vuelo }} · {{ $v->salida_programada?->format('d/m/Y') }}</option>@endforeach
        </select>
    </label>
    <label>Motivo <input type="text" name="motivo" maxlength="500" required></label>
    <button class="boton secundario">Mover guía</button>
    @error('vuelo_id')<span class="error">{{ $message }}</span>@enderror
</form>
@endif
