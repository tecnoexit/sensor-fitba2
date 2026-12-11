<?php

use Illuminate\Support\Facades\Schedule;

// Evalúa cada minuto si alguna sonda dejó de enviar datos.
Schedule::command('sensor:check-offline')
    ->everyMinute()
    ->withoutOverlapping();
