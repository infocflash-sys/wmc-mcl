<?php

namespace App\Modulos\Maestros\Http\Controllers;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Http\ControladorCatalogo;

/** Catalogo de clientes. */
class ClienteController extends ControladorCatalogo
{
    protected function modelo(): string
    {
        return Cliente::class;
    }

    /**
     * Declara el catalogo para el controlador generico: titulo, rutas, permisos, estados y campos con
     * sus reglas.
     */
    protected function config(): array
    {
        return [
            'titulo' => 'Clientes',
            'ruta' => 'clientes',
            'permiso' => 'maestros.clientes',
            'ficha' => true,   // el listado enlaza a la ficha (contactos, direcciones, notas)
            'estados' => ['activo' => 'Activo', 'inactivo' => 'Inactivo'],
            'campos' => [
                ['campo' => 'codigo', 'etiqueta' => 'Código', 'tipo' => 'text', 'listar' => true, 'mayusculas' => true, 'unico' => true, 'reglas' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_\-]+$/']],
                ['campo' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'text', 'listar' => true, 'reglas' => ['required', 'string', 'max:160']],
                ['campo' => 'razon_social', 'etiqueta' => 'Razón social', 'tipo' => 'text', 'reglas' => ['nullable', 'string', 'max:200']],
                ['campo' => 'identificacion_fiscal', 'etiqueta' => 'Identificación fiscal', 'tipo' => 'text', 'reglas' => ['nullable', 'string', 'max:40']],
                ['campo' => 'pais_codigo', 'etiqueta' => 'País (ISO 2)', 'tipo' => 'text', 'mayusculas' => true, 'reglas' => ['nullable', 'alpha', 'size:2']],
                ['campo' => 'plazo_pago_dias', 'etiqueta' => 'Plazo de pago (días)', 'tipo' => 'number', 'listar' => true, 'reglas' => ['required', 'integer', 'min:0', 'max:365']],
                ['campo' => 'moneda', 'etiqueta' => 'Moneda', 'tipo' => 'text', 'mayusculas' => true, 'listar' => true, 'reglas' => ['required', 'alpha', 'size:3']],
            ],
        ];
    }
}
