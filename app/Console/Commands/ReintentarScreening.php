<?php

namespace App\Console\Commands;

use App\Modulos\Administracion\Servicios\ServicioColaIntegraciones;
use App\Modulos\Aereo\Modelos\LineaScreening;
use App\Modulos\Aereo\Servicios\Screening\ProcesadorCorreos;
use Illuminate\Console\Command;

/** Reintenta las lineas de screening pendientes cuya espera ya vencio (por si el booking se cargo despues). Se programa cada 15 minutos. */
class ReintentarScreening extends Command
{
    protected $signature = 'screening:reintentar';
    protected $description = 'Reintenta el cruce de las líneas de screening pendientes con espera vencida';

    /** Recorre las tareas vencidas de la cola, reintenta cada linea y cuenta las que quedaron aplicadas. */
    public function handle(ProcesadorCorreos $procesador, ServicioColaIntegraciones $cola): int
    {
        $aplicadas = 0;
        foreach ($cola->vencidas()->where('integracion', 'screening') as $tarea) {
            if (! str_starts_with($tarea->referencia, 'linea:')) {
                continue;
            }
            $linea = LineaScreening::find((int) substr($tarea->referencia, 6));
            $linea && $procesador->reintentar($linea) && $aplicadas++;
        }
        $this->info("Líneas aplicadas en este reintento: {$aplicadas}.");

        return self::SUCCESS;
    }
}
