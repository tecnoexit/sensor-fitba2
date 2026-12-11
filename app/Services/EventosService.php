<?php

namespace App\Services;

use App\Models\Dispositivo;
use App\Models\Lectura;
use App\Models\LecturaExterior;

class EventosService
{
    /** Contador del firmware => tipo de evento en la base. */
    private const MAPA = [
        'power_on' => 'power_on',
        'brownout' => 'brownout',
        'crash_panic' => 'crash',
        'wdt_reset' => 'watchdog',
        'sw_reset' => 'sw_reset',
    ];

    /**
     * Compara los contadores acumulativos entre dos lecturas y registra
     * los eventos ocurridos en el período.
     */
    public function registrar(Dispositivo $dispositivo, Lectura|LecturaExterior $actual, Lectura|LecturaExterior $anterior): void
    {
        foreach (self::MAPA as $campo => $tipo) {
            $valorActual = (int) ($actual->{'cnt_'.$campo} ?? 0);
            $valorAnterior = (int) ($anterior->{'cnt_'.$campo} ?? 0);
            $delta = $valorActual - $valorAnterior;

            if ($delta > 0) {
                $dispositivo->eventos()->create([
                    'fecha_utc' => $actual->fecha_utc,
                    'tipo' => $tipo,
                    'cantidad' => $delta,
                    'reset_reason' => $actual->reset_reason,
                    'boot_count' => $actual->boot_count,
                    'detalle' => "Delta de {$campo} entre lecturas",
                ]);
            }
        }

        // Si el contador de arranques bajó, la sonda se restauró a fábrica
        // o se reemplazó el equipo. No computar deltas negativos.
        if (
            $actual->boot_count !== null
            && $anterior->boot_count !== null
            && $actual->boot_count < $anterior->boot_count
        ) {
            $dispositivo->eventos()->create([
                'fecha_utc' => $actual->fecha_utc,
                'tipo' => 'otro',
                'cantidad' => 1,
                'reset_reason' => $actual->reset_reason,
                'boot_count' => $actual->boot_count,
                'detalle' => 'Contadores reiniciados (boot_count disminuyó)',
            ]);
        }
    }
}
