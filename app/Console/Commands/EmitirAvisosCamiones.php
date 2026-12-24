<?php

namespace App\Console\Commands;

use App\Modulos\Transporte\Servicios\ServicioPrograma;
use Illuminate\Console\Command;

/** AVISOS DEL PROGRAMA DE CAMIONES: camiones que no llegaron y dia siguiente sin pedir. Corre cada 10 minutos (6 a 23 h de Miami). */
class EmitirAvisosCamiones extends Command
{
    protected $signature = 'transporte:avisos';
    protected $description = 'Emite los avisos del programa de camiones (camion sin llegada y día siguiente sin pedir)';

    /** Emite los avisos pendientes solo en la franja operativa de Miami y cuenta cuantos salieron. */
    public function handle(ServicioPrograma $programa): int
    {
        $hora = (int) now()->setTimezone(ServicioPrograma::ZONA)->format('G');
        if ($hora < 6 || $hora > 23) {
            return self::SUCCESS;
        }
        $this->info('Avisos emitidos: ' . $programa->avisos());

        return self::SUCCESS;
    }
}
