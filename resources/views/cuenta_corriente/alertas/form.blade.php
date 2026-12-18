{{-- Alta y edición de una alerta: qué evaluar (condición y umbral), a quién (clientes), cada cuánto, qué información enviar y a qué mails. --}}
@extends('layouts.app')
@section('titulo', $regla->exists ? 'Editar alerta' : 'Nueva alerta')

@section('contenido')
    @php $v = fn ($c, $d = null) => old($c, $regla->{$c} ?? $d); $dias = ['1' => 'Lunes', '2' => 'Martes', '3' => 'Miércoles', '4' => 'Jueves', '5' => 'Viernes', '6' => 'Sábado', '7' => 'Domingo']; $marcados = old('dias_semana', array_filter(explode(',', (string) $regla->dias_semana))); @endphp
    <div class="cabecera"><div><h1>{{ $regla->exists ? 'Editar alerta' : 'Nueva alerta' }}</h1><div class="sub">Importes en USD. El servidor revisa las alertas cada 15 minutos.</div></div><div class="acciones"><a class="btn secundario" href="{{ route('alertas_saldo.index') }}">Volver al listado</a></div></div>
    @if($errors->any())<div class="aviso error">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ $regla->exists ? route('alertas_saldo.update', $regla->id) : route('alertas_saldo.store') }}">@csrf
        <div class="tarjeta"><h3>1. Qué avisar</h3>
            <div class="filtros"><div><label>Nombre de la alerta</label><input name="nombre" required maxlength="120" size="40" value="{{ $v('nombre') }}"></div>
                <div><label>Condición</label><select name="condicion">@foreach($catalogo as $cod => [$nom, $uni, $ayuda])<option value="{{ $cod }}" @selected($v('condicion') === $cod) title="{{ $ayuda }}">{{ $nom }} ({{ $uni }})</option>@endforeach</select></div>
                <div><label>Umbral (USD o días)</label><input type="number" step="0.01" min="0" name="umbral" required value="{{ $v('umbral') }}"></div>
                <div><label>Cliente (vacío = todos)</label><select name="cliente_id"><option value="">Todos los clientes</option>@foreach($clientes as $c)<option value="{{ $c->id }}" @selected((string) $v('cliente_id') === (string) $c->id)>{{ $c->nombre }}</option>@endforeach</select></div></div>
            <small>Condiciones: {{ collect($catalogo)->map(fn ($c) => $c[0] . ': ' . $c[2])->implode(' · ') }}</small>
        </div>
        <div class="tarjeta"><h3>2. Cuándo avisar</h3>
            <div class="filtros"><div><label>Frecuencia</label><select name="frecuencia">@foreach(['diaria' => 'Todos los días', 'semanal' => 'Días de la semana', 'mensual' => 'Un día del mes'] as $k => $n)<option value="{{ $k }}" @selected($v('frecuencia') === $k)>{{ $n }}</option>@endforeach</select></div>
                <div><label>Hora (del servidor)</label><input type="time" name="hora" required value="{{ substr((string) $v('hora', '08:00'), 0, 5) }}"></div>
                <div><label>Día del mes (1-28, si es mensual)</label><input type="number" min="1" max="28" name="dia_mes" value="{{ $v('dia_mes') }}"></div>
                <div><label>No repetir al mismo cliente antes de (días; 0 = avisar siempre)</label><input type="number" min="0" max="365" name="reaviso_dias" value="{{ $v('reaviso_dias', 0) }}"></div></div>
            <div><label>Días de la semana (si es semanal)</label> @foreach($dias as $n => $nom)<label style="margin-right:12px"><input type="checkbox" name="dias_semana[]" value="{{ $n }}" @checked(in_array((string) $n, array_map('strval', $marcados), true))> {{ $nom }}</label>@endforeach</div>
        </div>
        <div class="tarjeta"><h3>3. Qué información enviar y a quién</h3>
            <label><input type="checkbox" name="solo_si_hay" value="1" @checked($v('solo_si_hay', true))> Enviar solo si algún cliente cumple la regla (si no, manda igual un aviso "sin casos")</label><br>
            <label><input type="checkbox" name="adjuntar_excel" value="1" @checked($v('adjuntar_excel', true))> Adjuntar el detalle en Excel (el cuerpo del mail ya trae la tabla de clientes con saldo, vencido, días de atraso y último pago)</label>
            <div><label>Destinatarios (un mail por línea, o separados por coma)</label><textarea name="emails" required rows="4" cols="60">{{ old('emails', $emails) }}</textarea></div>
        </div>
        <button class="btn" type="submit">Guardar alerta</button>
    </form>
@endsection
