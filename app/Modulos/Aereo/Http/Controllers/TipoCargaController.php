<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Modulos\Aereo\Modelos\TipoCarga;
use App\Nucleo\Http\ControladorCatalogo;

/** Catalogo de tipos de carga de una recepcion (bup = ya armada en ULD, loose = suelta...). */
class TipoCargaController extends ControladorCatalogo
{
    protected function modelo(): string
    {
        return TipoCarga::class;
    }

    /**
     * Declara el catalogo para el controlador generico: titulo, rutas, permisos, estados y campos con
     * sus reglas.
     */
    protected function config(): array
    {
        return [
            'titulo' => 'Tipos de carga',
            'ruta' => 'tipos_carga',
            'permiso' => 'aereo.tipos_carga',
            'estados' => ['activo' => 'Activo', 'inactivo' => 'Inactivo'],
            'campos' => [
                ['campo' => 'codigo', 'etiqueta' => 'Código', 'tipo' => 'text', 'listar' => true, 'unico' => true, 'reglas' => ['required', 'regex:/^[a-z][a-z0-9_]{1,29}$/']],
                ['campo' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'text', 'listar' => true, 'reglas' => ['required', 'string', 'max:80']],
            ],
        ];
    }
}
