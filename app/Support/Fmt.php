<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class Fmt
{
    public static function tz(): string
    {
        return (string) config('sensor.display_timezone', 'America/Argentina/Buenos_Aires');
    }

    /**
     * Convierte una fecha UTC a la zona del dashboard.
     */
    public static function local(?CarbonInterface $fecha, string $formato = 'd/m/Y H:i'): string
    {
        if (! $fecha) {
            return '—';
        }

        return Carbon::instance($fecha)->setTimezone(self::tz())->translatedFormat($formato);
    }

    public static function iso(?CarbonInterface $fecha): ?string
    {
        if (! $fecha) {
            return null;
        }

        return Carbon::instance($fecha)->setTimezone(self::tz())->toIso8601String();
    }

    public static function hace(?CarbonInterface $fecha): string
    {
        if (! $fecha) {
            return 'sin datos';
        }

        return Carbon::instance($fecha)->diffForHumans(now('UTC'), [
            'syntax' => Carbon::DIFF_RELATIVE_TO_NOW,
            'short' => true,
        ]);
    }

    public static function numero(null|int|float|string $valor, int $decimales = 1): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        return number_format((float) $valor, $decimales, ',', '.');
    }

    public static function uptime(?int $segundos): string
    {
        if ($segundos === null) {
            return '—';
        }

        $dias = intdiv($segundos, 86400);
        $horas = intdiv($segundos % 86400, 3600);
        $minutos = intdiv($segundos % 3600, 60);

        if ($dias > 0) {
            return "{$dias}d {$horas}h";
        }

        if ($horas > 0) {
            return "{$horas}h {$minutos}m";
        }

        return "{$minutos}m";
    }
}
