<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Alertas de saldo de la cuenta corriente: cada 15 minutos revisa que reglas tocan (requiere el cron "php artisan schedule:run" cada minuto).
\Illuminate\Support\Facades\Schedule::command('alertas:enviar')->everyFifteenMinutes()->withoutOverlapping();

// Screening por AWB: reintenta cada 15 minutos las lineas pendientes cuya espera ya vencio.
\Illuminate\Support\Facades\Schedule::command('screening:reintentar')->everyFifteenMinutes()->withoutOverlapping();

// Cola de choferes: cada 6 horas marca como vencidas las entradas que siguen esperando pasada su hora (igual que MCL).
\Illuminate\Support\Facades\Schedule::command('transporte:vencer-cola')->everySixHours()->withoutOverlapping();
\Illuminate\Support\Facades\Schedule::command('transporte:avisos')->everyTenMinutes()->withoutOverlapping();
