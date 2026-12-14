<?php

namespace App\Nucleo\Excepciones;

/**
 * Se lanza cuando se intenta un cambio de estado que la maquina de estados no permite
 * (o que exige un motivo y no se dio).
 */
class TransicionNoPermitida extends OperacionNoPermitida
{
}
