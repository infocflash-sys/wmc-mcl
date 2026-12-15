<?php

namespace App\Modulos\Maestros\Http\Controllers;

use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Nucleo\Http\ControladorCatalogo;
use Illuminate\Validation\Rule;

/** Catalogo de aeropuertos (con zona horaria). */
class AeropuertoController extends ControladorCatalogo
{
    protected function modelo(): string
    {
        return Aeropuerto::class;
    }

    /**
     * Declara el catalogo para el controlador generico: titulo, rutas, permisos, estados y campos con
     * sus reglas.
     */
    protected function config(): array
    {
        return [
            'titulo' => 'Aeropuertos',
            'ruta' => 'aeropuertos',
            'permiso' => 'maestros.aeropuertos',
            'estados' => ['activo' => 'Activo', 'inactivo' => 'Inactivo'],
            'campos' => [
                ['campo' => 'codigo_iata', 'etiqueta' => 'Código IATA', 'tipo' => 'text', 'listar' => true, 'mayusculas' => true, 'unico' => true, 'reglas' => ['required', 'alpha', 'size:3']],
                ['campo' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'text', 'listar' => true, 'reglas' => ['required', 'string', 'max:160']],
                ['campo' => 'ciudad', 'etiqueta' => 'Ciudad', 'tipo' => 'text', 'listar' => true, 'reglas' => ['nullable', 'string', 'max:120']],
                ['campo' => 'pais_codigo', 'etiqueta' => 'País (ISO 2)', 'tipo' => 'text', 'mayusculas' => true, 'reglas' => ['nullable', 'alpha', 'size:2']],
                // Debe ser una zona horaria valida del sistema (ej. America/New_York).
                ['campo' => 'zona_horaria', 'etiqueta' => 'Zona horaria', 'tipo' => 'text', 'listar' => true, 'reglas' => ['required', Rule::in(timezone_identifiers_list())]],
            ],
        ];
    }
}
