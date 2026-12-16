<?php

use Illuminate\Support\Facades\Schedule;

// Tareas diarias (el servidor debe correr `php artisan schedule:run` cada minuto).
// Los lunes, resumen de documentos de transportistas vencidos o por vencer.
Schedule::command('rastreo:document-alerts')->weeklyOn(1, '07:00')->timezone(config('rastreo.timezone'));
Schedule::command('rastreo:prune-locations')->dailyAt('03:00')->timezone(config('rastreo.timezone'));
