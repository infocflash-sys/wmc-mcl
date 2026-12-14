@extends('layouts.app')
@section('titulo', 'Panel')

@section('contenido')
    <h1>Hola, {{ auth()->user()->nombre }}</h1>
    <div class="tarjeta">
        <p>Fase 0 activa: acceso, usuarios, roles y auditoría. Los módulos de negocio se habilitan por fases:</p>
        <p>
            <span class="etiqueta activo">Administración</span>
            <span class="etiqueta planificado">Carga aérea</span>
            <span class="etiqueta planificado">Almacén</span>
            <span class="etiqueta planificado">Marítimo</span>
        </p>
        <p style="color:var(--suave)">Regla del sistema: nada se borra; todo cambia de estado y queda registrado en la auditoría.</p>
    </div>
@endsection
