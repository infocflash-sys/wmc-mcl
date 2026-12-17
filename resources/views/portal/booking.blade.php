{{-- Portal de clientes · un booking propio: sus guias y los formularios de carga individual y masiva. --}}
@extends('layouts.app')
@section('titulo', 'Booking #' . $booking->id)

@section('contenido')
    <div class="migas"><a href="{{ route('portal.index') }}">Mi carga</a> / Booking #{{ $booking->id }}</div>
    <div class="cabecera"><div><h1>Booking #{{ $booking->id }}</h1>
        <div class="sub">Vuelo {{ $booking->vuelo->numero_vuelo }} · {{ $booking->vuelo->aerolinea->nombre }} · {{ $booking->vuelo->origen->codigo_iata }}→{{ $booking->vuelo->destino->codigo_iata }} · {{ $booking->tipo->nombre }} · <span class="etiqueta {{ $booking->estado->codigo }}">{{ $booking->estado->nombre }}</span></div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if(session('errores_masivo'))
        <div class="aviso error"><strong>No se cargó ninguna guía (la carga es todo o nada). Corrija estas líneas:</strong><ul>@foreach(session('errores_masivo') as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @if($booking->admiteGuias())
        <form method="POST" class="tarjeta" action="{{ route('portal.guias.store', $booking->id) }}">
            @csrf
            <h2>Cargar una guía</h2>
            <div class="grilla g2">
                @foreach([['awb_normalizado', 'AWB (11 dígitos, prefijo ' . ($booking->vuelo->aerolinea->prefijo_awb ?: 'de la aerolínea') . ')', 'text'], ['piezas_declaradas', 'Piezas', 'number'], ['peso_bruto_kg', 'Peso bruto (kg)', 'number'], ['peso_cobrable_kg', 'Peso cobrable (kg)', 'number']] as [$campo, $etq, $tipo])
                    <div><label for="{{ $campo }}">{{ $etq }}</label><input type="{{ $tipo }}" id="{{ $campo }}" name="{{ $campo }}" value="{{ old($campo) }}" @if($tipo === 'number') step="0.001" @endif required>@error($campo)<div class="error">{{ $message }}</div>@enderror</div>
                @endforeach
                <div><label><input type="checkbox" name="tiene_mercancia_peligrosa" value="1" @checked(old('tiene_mercancia_peligrosa'))> Mercancía peligrosa</label></div>
                <div><label><input type="checkbox" name="tiene_baterias_litio" value="1" @checked(old('tiene_baterias_litio'))> Baterías de litio</label></div>
            </div>
            <button class="btn" type="submit">Cargar guía</button>
        </form>

        <form method="POST" class="tarjeta" action="{{ route('portal.guias.masivo', $booking->id) }}">
            @csrf
            <h2>Cargar varias guías juntas</h2>
            <p class="ayuda">Pegue una guía por línea: <code>AWB ; piezas ; peso bruto ; peso cobrable ; peligrosa (sí/no) ; litio (sí/no)</code> (las dos últimas son opcionales; sirve también separar con tabulación al pegar desde una planilla). Si una línea falla no se carga ninguna.</p>
            <textarea name="lineas" rows="8" required placeholder="134-12345675;3;100;120">{{ old('lineas') }}</textarea>
            <button class="btn" type="submit">Cargar el lote</button>
        </form>
    @else
        <div class="aviso atencion">Este booking ya no admite nuevas guías.</div>
    @endif

    <div class="tarjeta">
        <h2>Guías del booking ({{ $guias->count() }})</h2>
        <table class="tabla"><thead><tr><th>AWB</th><th>Piezas</th><th>Bruto kg</th><th>Cobrable kg</th><th>Estado</th><th>Documentos</th></tr></thead><tbody>
        @forelse($guias as $g)
            <tr><td class="mono">{{ substr($g->awb_normalizado, 0, 3) }}-{{ substr($g->awb_normalizado, 3) }}</td><td>{{ $g->piezas_declaradas }}</td><td>{{ (float) $g->peso_bruto_kg }}</td><td>{{ (float) $g->peso_cobrable_kg }}</td><td>{{ $g->estado->nombre }}</td>
                <td>@foreach($g->documentos->filter(fn ($x) => $x->estaEn('vigente')) as $d)<div><a href="{{ route('documentos.descargar', $d->id) }}">{{ \App\Modulos\Aereo\Modelos\Guia::TIPOS_DOCUMENTO[$d->tipo] ?? $d->tipo }} v{{ $d->version }}</a></div>@endforeach
                    @if($booking->admiteGuias())<form method="POST" enctype="multipart/form-data" action="{{ route('portal.guias.documento', $g->id) }}">@csrf<select name="tipo">@foreach(\App\Modulos\Aereo\Modelos\Guia::TIPOS_DOCUMENTO as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select> <input type="file" name="archivo" required> <button class="btn secundario" type="submit">Subir</button></form>@endif</td></tr>
        @empty
            <tr><td colspan="6" class="ayuda">Todavía no cargó guías.</td></tr>
        @endforelse
        </tbody></table>
    </div>
@endsection
