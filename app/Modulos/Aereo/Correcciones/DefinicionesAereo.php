<?php

namespace App\Modulos\Aereo\Correcciones;

/**
 * Proveedor de definiciones de CORRECCION CONTROLADA del modulo AEREO (lo registra config/correcciones.php).
 * Cada entidad corregible tiene su propia clase: DefinicionGuia y DefinicionBooking. Una entidad nueva del aereo
 * (manifiesto, ULD...) se agrega creando su clase y sumandola a la lista de abajo.
 *
 * El motor generico (ServicioCorrecciones) pone la transaccion, los puntos de no retorno, el libro de correcciones
 * y la auditoria; las definiciones solo declaran lo propio de cada entidad.
 */
class DefinicionesAereo
{
    /** @return array<string,array> entidad => definicion */
    public static function definiciones(): array
    {
        return [
            'guia' => DefinicionGuia::definicion(),
            'booking' => DefinicionBooking::definicion(),
            'vuelo' => DefinicionVuelo::definicion(),
            'recepcion' => DefinicionRecepcion::definicion(),
            'retiro' => DefinicionRetiro::definicion(),
            'pedido_retiro' => DefinicionPedidoRetiro::definicion(),
            'hold' => DefinicionHold::definicion(),
            'screening' => DefinicionScreening::definicion(),
            'manifiesto' => DefinicionManifiesto::definicion(),
        ];
    }
}
