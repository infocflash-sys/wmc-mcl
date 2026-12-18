<?php

namespace App\Console\Commands;

use App\Modulos\CuentaCorriente\Servicios\ServicioAlertas;
use Illuminate\Console\Command;

/** Envia las alertas de saldo que tocan ahora (lo corre el programador de tareas cada 15 minutos). */
class EnviarAlertasSaldo extends Command
{
    protected $signature = 'alertas:enviar';
    protected $description = 'Envía por mail las alertas de saldos de clientes que tocan en este momento';

    /** Ejecuta cada regla pendiente y muestra el resultado de cada una. */
    public function handle(ServicioAlertas $s): int
    {
        foreach ($s->pendientes() as $regla) {
            $envio = $s->ejecutar($regla);
            $this->line($regla->nombre . ': ' . $envio->estado->nombre . ' · ' . $envio->clientes . ' clientes · ' . $envio->detalle);
        }

        return self::SUCCESS;
    }
}
