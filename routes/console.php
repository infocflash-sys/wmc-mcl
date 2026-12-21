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
