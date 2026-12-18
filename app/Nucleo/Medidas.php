<?php

namespace App\Nucleo;

/*
 * Conversion de pesos y medidas (defecto #17): lo tipeado en libras o pulgadas se convierte a kg o cm para calcular, pero el valor original
 * y su unidad se guardan aparte. Factores exactos: 1 lb = 0,45359237 kg; 1 in = 2,54 cm.
 */
class Medidas
{
    /** Peso tipeado y su unidad (kg|lb) a kilos, con 3 decimales. */
    public static function aKg(?float $valor, string $unidad): ?float
    {
        return $valor === null ? null : round($unidad === 'lb' ? $valor * 0.45359237 : $valor, 3);
    }

    /** Medida tipeada y su unidad (cm|in) a centimetros, con 2 decimales. */
    public static function aCm(?float $valor, string $unidad): ?float
    {
        return $valor === null ? null : round($unidad === 'in' ? $valor * 2.54 : $valor, 2);
    }
}
