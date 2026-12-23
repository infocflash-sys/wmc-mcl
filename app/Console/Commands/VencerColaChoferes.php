<?php

namespace App\Console\Commands;

use App\Modulos\Transporte\Servicios\ServicioTransporte;
use Illuminate\Console\Command;

/**
 * VENCE LA COLA DE CHOFERES SOLA (funcion `cleanupDriverQueue` de MCL, cada 6 horas). La regla vive en
 * ServicioTransporte::vencerCola() (un aviso esperando pasa a "vencida" cuando se cumplen las 3 h; nunca se borra y los
 * vinculados no se tocan); aqui solo se la programa para que no dependa de que alguien abra la pantalla.
 */
class VencerColaChoferes extends Command
{
    protected $signature = 'transporte:vencer-cola';
    protected $description = 'Marca como vencidas las entradas de la cola de choferes que siguen esperando pasada su hora';

    /** Ejecuta el vencimiento e informa cuantas entradas pasaron a vencida. */
    public function handle(ServicioTransporte $transporte): int
    {
        $this->info('Entradas de la cola marcadas como vencidas: ' . $transporte->vencerCola() . '.');

        return self::SUCCESS;
    }
}
