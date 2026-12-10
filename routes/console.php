<?php

use Illuminate\Support\Facades\Schedule;

// Evalúa cada 5 minutos si alguna sonda dejó de enviar datos.
Schedule::command('sensor:check-offline')
    ->everyFiveMinutes()
    ->withoutOverlapping();
