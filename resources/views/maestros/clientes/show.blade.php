{{-- Ficha del cliente: datos, contactos (uno principal), direcciones y notas internas. --}}
@extends('layouts.app')
@section('titulo', 'Cliente ' . $cliente->nombre)
@php
    $u = auth()->user();
    $edita = $u->tienePermiso('maestros.clientes.modificar');
    $tiposC = \App\Modulos\Maestros\Modelos\ClienteContacto::TIPOS;
    $tiposD = \App\Modulos\Maestros\Modelos\ClienteDireccion::TIPOS;
@endphp

@section('contenido')
    <div class="migas"><a href="{{ route('clientes.index') }}">Clientes</a> / {{ $cliente->nombre }}</div>
    <div class="cabecera">
        <div>
            <h1>{{ $cliente->nombre }} <span class="etiqueta {{ $cliente->estado->codigo }}">{{ $cliente->estado->nombre }}</span></h1>
            <div class="sub"><span class="mono">{{ $cliente->codigo }}</span> · {{ $cliente->razon_social ?: 'sin razón social' }} · ID fiscal {{ $cliente->identificacion_fiscal ?: '—' }} · {{ $cliente->moneda }} · pago a {{ $cliente->plazo_pago_dias }} días</div>
        </div>
        <div class="acciones">
            @if($u->tienePermiso('maestros.clientes.modificar'))<a class="btn secundario" href="{{ route('clientes.edit', $cliente->id) }}">Editar datos</a>@endif
            @if($u->tienePermiso('aereo.clientes_config.ver'))<a class="btn secundario" href="{{ route('aereo.clientes.config', $cliente->id) }}">Configuración aérea</a>@endif
        </div>
    </div>

    @include('componentes.autoria', ['modelo' => $cliente])
    {{-- Contactos --}}
    <div class="tarjeta tabla-wrap">
        <h2>Contactos</h2>
        <table>
            <thead><tr><th>Nombre</th><th>Tipo</th><th>Correo</th><th>Teléfono</th><th>Situación</th><th></th></tr></thead>
            <tbody>
            @forelse($contactos as $c)
                <tr class="{{ $c->estado->codigo === 'inactivo' ? 'anulado' : '' }}">
                    <td><strong>{{ $c->nombre }}</strong>@if($c->es_principal) <span class="etiqueta activo">principal</span>@endif<div class="suave">{{ $c->cargo }}</div></td>
                    <td>{{ $tiposC[$c->tipo] ?? $c->tipo }}</td><td>{{ $c->email ?: '—' }}</td><td>{{ $c->telefono ?: '—' }}</td>
                    <td><span class="etiqueta {{ $c->estado->codigo }}">{{ $c->estado->nombre }}</span></td>
                    <td>
                        @if($edita)
                            <details><summary class="btn secundario chico" style="display:inline-block">Editar</summary>
                                <form method="POST" action="{{ route('clientes.contactos.update', [$cliente->id, $c->id]) }}" class="fila" style="margin-top:8px">
                                    @csrf @method('PUT')
                                    <input type="text" name="nombre" value="{{ $c->nombre }}" required placeholder="Nombre">
                                    <input type="text" name="cargo" value="{{ $c->cargo }}" placeholder="Cargo">
                                    <select name="tipo">@foreach($tiposC as $k => $n)<option value="{{ $k }}" @selected($c->tipo === $k)>{{ $n }}</option>@endforeach</select>
                                    <input type="email" name="email" value="{{ $c->email }}" placeholder="Correo">
                                    <input type="text" name="telefono" value="{{ $c->telefono }}" placeholder="Teléfono">
                                    <label class="check"><input type="checkbox" name="es_principal" value="1" @checked($c->es_principal)> principal</label>
                                    <button class="btn chico" type="submit">Guardar</button>
                                </form>
                            </details>
                            @php $a = $c->estado->codigo === 'activo' ? ['inactivo', 'Desactivar'] : ['activo', 'Activar']; @endphp
                            <form method="POST" action="{{ route('clientes.contactos.estado', [$cliente->id, $c->id]) }}" style="display:flex; gap:4px; margin-top:6px">@csrf
                                <input type="hidden" name="estado" value="{{ $a[0] }}"><input type="text" name="motivo" placeholder="Motivo" required style="width:110px"><button class="btn secundario chico" type="submit">{{ $a[1] }}</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="vacio">Sin contactos cargados.</td></tr>
            @endforelse
            </tbody>
        </table>
        @if($edita)
            <form method="POST" action="{{ route('clientes.contactos.store', $cliente->id) }}" style="margin-top:14px">
                @csrf
                <h3 style="margin:0 0 6px">Agregar contacto</h3>
                @error('email')<div class="error-campo">{{ $message }}</div>@enderror
                @error('telefono')<div class="error-campo">{{ $message }}</div>@enderror
                <div class="fila">
                    <div><input type="text" name="nombre" placeholder="Nombre *" required maxlength="120"></div>
                    <div><input type="text" name="cargo" placeholder="Cargo" maxlength="80"></div>
                    <div><select name="tipo">@foreach($tiposC as $k => $n)<option value="{{ $k }}">{{ $n }}</option>@endforeach</select></div>
                    <div><input type="email" name="email" placeholder="Correo" maxlength="160"></div>
                    <div><input type="text" name="telefono" placeholder="Teléfono" maxlength="40"></div>
                </div>
                <label class="check"><input type="checkbox" name="es_principal" value="1"> Contacto principal</label>
                <p><button class="btn" type="submit">Agregar contacto</button></p>
            </form>
        @endif
    </div>

    {{-- Direcciones --}}
    <div class="tarjeta tabla-wrap">
        <h2>Direcciones</h2>
        <table>
            <thead><tr><th>Tipo</th><th>Dirección</th><th>Ciudad</th><th>País</th><th>Situación</th><th></th></tr></thead>
            <tbody>
            @forelse($direcciones as $d)
                <tr class="{{ $d->estado->codigo === 'inactivo' ? 'anulado' : '' }}">
                    <td>{{ $tiposD[$d->tipo] ?? $d->tipo }}</td>
                    <td>{{ $d->linea1 }}{{ $d->linea2 ? ', ' . $d->linea2 : '' }}</td>
                    <td>{{ $d->ciudad }}{{ $d->provincia_estado ? ', ' . $d->provincia_estado : '' }} {{ $d->codigo_postal }}</td>
                    <td>{{ $d->pais_codigo }}</td>
                    <td><span class="etiqueta {{ $d->estado->codigo }}">{{ $d->estado->nombre }}</span></td>
                    <td>
                        @if($edita)
                            <details><summary class="btn secundario chico" style="display:inline-block">Editar</summary>
                                <form method="POST" action="{{ route('clientes.direcciones.update', [$cliente->id, $d->id]) }}" class="fila" style="margin-top:8px">
                                    @csrf @method('PUT')
                                    <select name="tipo">@foreach($tiposD as $k => $n)<option value="{{ $k }}" @selected($d->tipo === $k)>{{ $n }}</option>@endforeach</select>
                                    <input type="text" name="linea1" value="{{ $d->linea1 }}" required placeholder="Dirección">
                                    <input type="text" name="linea2" value="{{ $d->linea2 }}" placeholder="Piso / depto">
                                    <input type="text" name="ciudad" value="{{ $d->ciudad }}" required placeholder="Ciudad">
                                    <input type="text" name="provincia_estado" value="{{ $d->provincia_estado }}" placeholder="Provincia / estado">
                                    <input type="text" name="codigo_postal" value="{{ $d->codigo_postal }}" placeholder="CP">
                                    <input type="text" name="pais_codigo" value="{{ $d->pais_codigo }}" required maxlength="2" placeholder="País" style="width:70px">
                                    <button class="btn chico" type="submit">Guardar</button>
                                </form>
                            </details>
                            @php $a = $d->estado->codigo === 'activo' ? ['inactivo', 'Desactivar'] : ['activo', 'Activar']; @endphp
                            <form method="POST" action="{{ route('clientes.direcciones.estado', [$cliente->id, $d->id]) }}" style="display:flex; gap:4px; margin-top:6px">@csrf
                                <input type="hidden" name="estado" value="{{ $a[0] }}"><input type="text" name="motivo" placeholder="Motivo" required style="width:110px"><button class="btn secundario chico" type="submit">{{ $a[1] }}</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="vacio">Sin direcciones cargadas.</td></tr>
            @endforelse
            </tbody>
        </table>
        @if($edita)
            <form method="POST" action="{{ route('clientes.direcciones.store', $cliente->id) }}" style="margin-top:14px">
                @csrf
                <h3 style="margin:0 0 6px">Agregar dirección</h3>
                @foreach(['tipo', 'linea1', 'ciudad', 'pais_codigo'] as $campo)@error($campo)<div class="error-campo">{{ $message }}</div>@enderror @endforeach
                <div class="fila">
                    <div><select name="tipo">@foreach($tiposD as $k => $n)<option value="{{ $k }}">{{ $n }}</option>@endforeach</select></div>
                    <div><input type="text" name="linea1" placeholder="Dirección *" required maxlength="160"></div>
                    <div><input type="text" name="linea2" placeholder="Piso / depto" maxlength="160"></div>
                    <div><input type="text" name="ciudad" placeholder="Ciudad *" required maxlength="80"></div>
                </div>
                <div class="fila">
                    <div><input type="text" name="provincia_estado" placeholder="Provincia / estado" maxlength="80"></div>
                    <div><input type="text" name="codigo_postal" placeholder="Código postal" maxlength="20"></div>
                    <div><input type="text" name="pais_codigo" placeholder="País (ISO 2) *" required maxlength="2"></div>
                </div>
                <p><button class="btn" type="submit">Agregar dirección</button></p>
            </form>
        @endif
    </div>

    @include('maestros.clientes._partes')

    {{-- Notas internas --}}
    <form method="POST" class="tarjeta" action="{{ route('clientes.notas', $cliente->id) }}">
        @csrf @method('PUT')
        <h2>Notas internas</h2>
        <textarea name="notas" maxlength="2000" @disabled(! $edita)>{{ old('notas', $cliente->notas) }}</textarea>
        @if($edita)<p style="margin-bottom:0"><button class="btn secundario" type="submit">Guardar notas</button></p>@endif
    </form>
@endsection
