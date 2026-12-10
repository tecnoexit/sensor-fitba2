<?php

namespace App\Console\Commands;

use App\Services\AlertasService;
use Illuminate\Console\Command;

class CheckOffline extends Command
{
    protected $signature = 'sensor:check-offline';

    protected $description = 'Genera y resuelve alertas de conectividad de las sondas.';

    public function handle(AlertasService $alertas): int
    {
        $resultado = $alertas->evaluarOffline();

        $this->info("Conectividad evaluada. Alertas nuevas: {$resultado['creadas']}.");

        return self::SUCCESS;
    }
}
