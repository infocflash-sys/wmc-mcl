{{-- Carga manual de un correo de certificado (mientras no haya buzon conectado): se pega el asunto y el cuerpo. --}}
@extends('layouts.app')
@section('titulo', 'Cargar correo de screening')

@section('contenido')
    <h1>Cargar correo de screening</h1>
    <form method="POST" class="tarjeta" style="max-width:720px" action="{{ route('aereo.screening_correos.store') }}">
        @csrf
        @include('componentes.campo', ['nombre' => 'asunto', 'etiqueta' => 'Asunto', 'requerido' => true])
        <label for="cuerpo">Cuerpo del correo *</label>
        <textarea id="cuerpo" name="cuerpo" rows="14" required>{{ old('cuerpo') }}</textarea>
        @error('cuerpo')<div class="error-campo">{{ $message }}</div>@enderror
        @include('componentes.campo', ['nombre' => 'mensaje_id', 'etiqueta' => 'Id del mensaje (opcional)', 'ayuda' => 'Si ya cargó este correo antes, no se procesa de nuevo.'])
        <p><button class="btn" type="submit">Procesar</button></p>
    </form>
@endsection
