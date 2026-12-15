{{-- Alta y edicion de un rol y matriz de permisos por modulo (los internos se deshabilitan en roles de cliente). --}}
@extends('layouts.app')
@section('titulo', $rol->exists ? 'Rol ' . $rol->nombre : 'Nuevo rol')

@section('contenido')
    <div class="migas"><a href="{{ route('roles.index') }}">Roles</a> / {{ $rol->exists ? $rol->nombre : 'Nuevo' }}</div>
    <div class="cabecera"><h1>{{ $rol->exists ? $rol->nombre : 'Nuevo rol' }} @if($rol->exists)<span class="etiqueta {{ $rol->estado->codigo }}">{{ $rol->estado->nombre }}</span>@endif</h1></div>

    @if($rol->exists && $rol->esProtegido())
        <div class="aviso info">Rol del sistema: tiene todos los permisos y no se puede desactivar ni modificar. Es la garantía de que siempre haya quien administre.</div>
    @endif

    <form method="POST" class="tarjeta" style="max-width:640px" action="{{ $rol->exists ? route('roles.update', $rol) : route('roles.store') }}">
        @csrf
        @if($rol->exists) @method('PUT') @endif
        <h2>Datos</h2>
        @unless($rol->exists)
            @include('componentes.campo', ['nombre' => 'codigo', 'etiqueta' => 'Código', 'requerido' => true, 'ayuda' => 'Minúsculas, números y guion bajo. No se puede cambiar después.', 'attrs' => 'maxlength="40"'])
        @else
            <p class="suave">Código: <span class="mono">{{ $rol->codigo }}</span> (no se modifica)</p>
        @endunless
        @unless($rol->exists)
            <label for="ambito">Ámbito</label>
            <select id="ambito" name="ambito"><option value="interno">Interno (personal de la empresa)</option><option value="cliente" @selected(old('ambito') === 'cliente')>Cliente (usuarios externos de un cliente)</option></select>
            <div class="ayuda">No se cambia después. Un rol de cliente solo admite permisos marcados como externos.</div>
        @else
            <p class="suave">Ámbito: <strong>{{ $rol->ambito === 'cliente' ? 'Cliente (externo)' : 'Interno' }}</strong> (no se modifica)</p>
        @endunless
        @include('componentes.campo', ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'valor' => $rol->nombre, 'requerido' => true, 'attrs' => 'maxlength="80"'])
        @include('componentes.campo', ['nombre' => 'descripcion', 'etiqueta' => 'Descripción', 'valor' => $rol->descripcion, 'attrs' => 'maxlength="255"'])
        @if(! $rol->exists || ! $rol->esProtegido())
            <p style="margin-top:16px"><button class="btn" type="submit">Guardar datos</button></p>
        @endif
    </form>

    @if($rol->exists && auth()->user()->tienePermiso('administracion.roles.asignar_permisos'))
        <form method="POST" class="tarjeta" action="{{ route('roles.permisos', $rol) }}">
            @csrf
            <h2>Permisos del rol</h2>
            <p class="ayuda">Solo puede otorgar permisos que usted mismo tiene. Quitar un permiso no borra nada: queda inactivo y registrado en la auditoría.</p>
            @error('permisos')<div class="error-campo">{{ $message }}</div>@enderror
            @foreach($modulos as $nombreModulo => $permisos)
                <h3 style="margin:16px 0 4px">{{ $nombreModulo }}</h3>
                <div class="grilla g3">
                    @foreach($permisos as $p)
                        @php $propio = auth()->user()->tienePermiso($p->codigo); $marcado = in_array($p->codigo, old('permisos', $marcados), true); @endphp
                        <label class="check" style="margin:2px 0" title="{{ $p->codigo }}">
                            <input type="checkbox" name="permisos[]" value="{{ $p->codigo }}" @checked($marcado)
                                @disabled($rol->esProtegido() || (! $propio && ! $marcado) || ($rol->ambito === 'cliente' && ! $p->externo))>
                            <span>{{ $p->nombre }}@if($p->externo) <span class="etiqueta en_proceso">externo</span>@endif<br><span class="suave mono" style="font-size:11px">{{ $p->codigo }}</span></span>
                        </label>
                    @endforeach
                </div>
            @endforeach
            @unless($rol->esProtegido())
                <p style="margin-top:16px"><button class="btn" type="submit">Guardar permisos</button></p>
            @endunless
        </form>
    @endif
@endsection
