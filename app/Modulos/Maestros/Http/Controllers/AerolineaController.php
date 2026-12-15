<?php

namespace App\Modulos\Maestros\Http\Controllers;

use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Nucleo\Http\ControladorCatalogo;

/** Catalogo de aerolineas. */
class AerolineaController extends ControladorCatalogo
{
    protected function modelo(): string
    {
        return Aerolinea::class;
    }

    /**
     * Declara el catalogo para el controlador generico: titulo, rutas, permisos, estados y campos con
     * sus reglas.
     */
    protected function config(): array
    {
        return [
            'titulo' => 'Aerolíneas',
            'ruta' => 'aerolineas',
            'permiso' => 'maestros.aerolineas',
            'estados' => ['activo' => 'Activo', 'inactivo' => 'Inactivo'],
            'campos' => [
                ['campo' => 'codigo_iata', 'etiqueta' => 'Código IATA', 'tipo' => 'text', 'listar' => true, 'mayusculas' => true, 'unico' => true, 'reglas' => ['required', 'alpha_num', 'min:2', 'max:3']],
                ['campo' => 'prefijo_awb', 'etiqueta' => 'Prefijo de guía (3 dígitos)', 'tipo' => 'text', 'listar' => true, 'unico' => true, 'reglas' => ['nullable', 'digits:3']],
                ['campo' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'text', 'listar' => true, 'reglas' => ['required', 'string', 'max:120']],
            ],
        ];
    }
}
