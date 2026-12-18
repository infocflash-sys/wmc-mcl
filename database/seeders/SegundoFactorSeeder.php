<?php

namespace Database\Seeders;

use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/** Estados de los codigos de respaldo del segundo factor (disponible -> usado, sin vuelta atras). */
class SegundoFactorSeeder extends Seeder
{
    /** Declara el catalogo de estados (idempotente). */
    public function run(): void
    {
        DeclaradorEstados::declarar('codigo_respaldo', ['disponible' => 'Disponible', 'usado' => 'Usado'], [['disponible', 'usado']], false, ['usado']);
    }
}
