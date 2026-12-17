<?php

namespace App\Modulos\Aereo\Correcciones;

use App\Modulos\Aereo\Modelos\PedidoRetiro;

/**
 * CORRECCION CONTROLADA del PEDIDO DE RETIRO: datos de contacto y plazos. Se bloquea con el pedido procesado
 * (ya genero su retiro) o cancelado.
 */
class DefinicionPedidoRetiro
{
    /** Definicion que consume el motor. */
    public static function definicion(): array
    {
        return [
            'etiqueta' => 'Pedido de retiro',
            'modelo' => PedidoRetiro::class,
            'permiso_corregir' => 'aereo.pedidos_retiro.corregir',
            'permiso_forzar' => 'aereo.pedidos_retiro.forzar_estado',
            'ruta_ficha' => 'aereo.pedidos_retiro.show',
            'resumen' => fn (PedidoRetiro $p) => 'Pedido de retiro #' . $p->id,
            'contextos' => ['pedido_retiro' => fn (PedidoRetiro $p) => $p],
            'campos' => [
                'ubicacion_retiro' => ['etiqueta' => 'Ubicación de retiro', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:255']],
                'contacto' => ['etiqueta' => 'Contacto', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:120']],
                'telefono' => ['etiqueta' => 'Teléfono', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:60']],
                'listo_desde' => ['etiqueta' => 'Listo desde', 'tipo' => 'texto', 'ayuda' => 'AAAA-MM-DD HH:MM:SS en UTC.', 'reglas' => ['nullable', 'date']],
                'ultimo_dia_libre' => ['etiqueta' => 'Último día libre', 'tipo' => 'texto', 'ayuda' => 'AAAA-MM-DD.', 'reglas' => ['nullable', 'date']],
                'notas' => ['etiqueta' => 'Notas', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:2000']],
            ],
        ];
    }
}
