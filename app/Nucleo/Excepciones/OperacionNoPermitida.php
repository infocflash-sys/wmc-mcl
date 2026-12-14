<?php

namespace App\Nucleo\Excepciones;

use RuntimeException;

/**
 * Se lanza cuando alguien intenta algo que las reglas del proyecto prohiben
 * (por ejemplo borrar un elemento o modificar la auditoria).
 */
class OperacionNoPermitida extends RuntimeException
{
}
