<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Corre el trabajador de cola 1 sola vez por minuto hasta agotar los trabajos
// Ideal para hospederías compartidas (cPanel/Wiroos) sin supervisorD.
Schedule::call(function () {
    Artisan::call('queue:work', ['--stop-when-empty' => true]);
})->name('queue-worker-sync')->everyMinute()->withoutOverlapping();

// Tarea diaria de eliminación de fotos históricas (Día 365) y Alertas (Día 358)
Schedule::call(function () {
    Artisan::call('app:clean-expired-photos');
})->name('app-cleaner-sync')->dailyAt('02:00')->withoutOverlapping();

// Recordatorio diario automático del Calendario de Tomas:
// Se evalúa cada hora entre 08:00 y 20:00, pero cada calendario guarda last_notified_date
// para garantizar estrictamente 1 solo email por día mientras haya tomas abiertas o vencidas.
Schedule::call(function () {
    Artisan::call('app:notify-scheduled-measurements');
})->name('schedule-daily-reminders')->hourly()->between('08:00', '20:00')->withoutOverlapping();