{{-- KPI: selector de mes compartido por los tableros que filtran por mes. --}}
<form method="GET" class="tarjeta fila"><div><label>Mes</label><select name="mes">@foreach($meses as $m)<option value="{{ $m }}" @selected($m === $mes)>{{ $m }}</option>@endforeach</select></div><div><button class="boton">Ver</button></div></form>
