{{-- Formulario generico de alta/edicion de catalogos. Recibe $config y $registro (nuevo o existente). --}}
@extends('layouts.app')
@section('titulo', ($registro->exists ? 'Editar ' : 'Nuevo ') . $config['titulo'])

@section('contenido')
    <h1>{{ $registro->exists ? 'Editar' : 'Nuevo' }} — {{ $config['titulo'] }}</h1>
    <div class="tarjeta" style="max-width:560px">
        <form method="POST" action="{{ $registro->exists ? route($config['ruta'] . '.update', $registro->id) : route($config['ruta'] . '.store') }}">
            @csrf
            @if($registro->exists) @method('PUT') @endif

            @foreach($config['campos'] as $campo)
                @if($campo['tipo'] === 'checkbox')
                    <label class="check"><input type="checkbox" name="{{ $campo['campo'] }}" value="1" @checked(old($campo['campo'], $registro->exists ? $registro->{$campo['campo']} : ($campo['defecto'] ?? false)))> {{ $campo['etiqueta'] }}</label>
                    @continue
                @endif
                <label for="{{ $campo['campo'] }}">{{ $campo['etiqueta'] }}</label>
                <input type="{{ $campo['tipo'] === 'number' ? 'number' : 'text' }}"
                       id="{{ $campo['campo'] }}" name="{{ $campo['campo'] }}"
                       value="{{ old($campo['campo'], $registro->{$campo['campo']}) }}">
                @error($campo['campo'])<div class="error-campo">{{ $message }}</div>@enderror
            @endforeach

            <p>
                <button class="btn" type="submit">Guardar</button>
                <a class="btn secundario" href="{{ route($config['ruta'] . '.index') }}">Cancelar</a>
            </p>
        </form>
    </div>
@endsection
