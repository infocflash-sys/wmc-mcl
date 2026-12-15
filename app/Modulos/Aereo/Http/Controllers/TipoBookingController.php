<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Nucleo\Http\ControladorCatalogo;

/** Catalogo de tipos de booking (ecommerce, simple, mawb, export...). `requiere_recepcion` define el circuito de sus guias. */
class TipoBookingController extends ControladorCatalogo
{
    protected function modelo(): string
    {
        return TipoBooking::class;
    }

    /**
     * Declara el catalogo para el controlador generico: titulo, rutas, permisos, estados y campos con
     * sus reglas.
     */
    protected function config(): array
    {
        return [
            'titulo' => 'Tipos de booking',
            'ruta' => 'tipos_booking',
            'permiso' => 'aereo.tipos_booking',
            'estados' => ['activo' => 'Activo', 'inactivo' => 'Inactivo'],
            'campos' => [
                ['campo' => 'codigo', 'etiqueta' => 'Código', 'tipo' => 'text', 'listar' => true, 'unico' => true, 'reglas' => ['required', 'regex:/^[a-z][a-z0-9_]{1,29}$/']],
                ['campo' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'text', 'listar' => true, 'reglas' => ['required', 'string', 'max:80']],
                ['campo' => 'requiere_recepcion', 'etiqueta' => 'Sus guías deben pasar por recepción física antes de despacharse', 'tipo' => 'checkbox', 'listar' => true, 'defecto' => true],
            ],
        ];
    }
}
