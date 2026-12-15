{{-- Listado generico de catalogos. Recibe $config (declaracion del catalogo) y $registros (paginados). --}}
@extends('layouts.app')
@section('titulo', $config['titulo'])

@section('contenido')
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h1>{{ $config['titulo'] }}</h1>
        @if(auth()->user()->tienePermiso($config['permiso'] . '.crear'))
            <a class="btn" href="{{ route($config['ruta'] . '.create') }}">Nuevo</a>
        @endif
    </div>

    @if($errors->any())<div class="aviso error">{{ $errors->first() }}</div>@endif

    <div class="tarjeta">
        <table>
            <thead>
            <tr>
                @foreach($config['campos'] as $campo)@if(! empty($campo['listar']))<th>{{ $campo['etiqueta'] }}</th>@endif @endforeach
                <th>Estado</th><th>Acciones</th>
            </tr>
            </thead>
            <tbody>
            @foreach($registros as $r)
                <tr>
                    @foreach($config['campos'] as $campo)@if(! empty($campo['listar']))<td>{{ ($campo['tipo'] ?? '') === 'checkbox' ? ($r->{$campo['campo']} ? 'Sí' : 'No') : $r->{$campo['campo']} }}</td>@endif @endforeach
                    <td><span class="etiqueta {{ $r->estado->codigo }}">{{ $r->estado->nombre }}</span></td>
                    <td>
                        @if(! empty($config['ficha']))<a href="{{ route($config['ruta'] . '.show', $r->id) }}">Ficha</a> @endif
                        @if(auth()->user()->tienePermiso($config['permiso'] . '.modificar'))
                            <a href="{{ route($config['ruta'] . '.edit', $r->id) }}">Editar</a>
                        @endif
                        {{-- No hay boton "eliminar": solo cambio de estado con motivo. --}}
                        @if(auth()->user()->tienePermiso($config['permiso'] . '.cambiar_estado'))
                            <form method="POST" action="{{ route($config['ruta'] . '.estado', $r->id) }}" style="display:flex; gap:6px; margin-top:6px;">
                                @csrf
                                <select name="estado" style="width:auto">
                                    @foreach($config['estados'] as $codigo => $nombre)
                                        <option value="{{ $codigo }}" @selected($r->estado->codigo === $codigo)>{{ $nombre }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="motivo" placeholder="Motivo (obligatorio)" required>
                                <button class="btn secundario" type="submit">Cambiar</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        {{ $registros->links() }}
    </div>
@endsection
