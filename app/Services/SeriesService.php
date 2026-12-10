<?php

namespace App\Services;

use App\Models\Dispositivo;
use App\Models\Lectura;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

class SeriesService
{
    public const METRICAS = [
        'temp_alto' => ['etiqueta' => 'Temp. alto', 'unidad' => '°C', 'grupo' => 'temp'],
        'temp_medio' => ['etiqueta' => 'Temp. medio', 'unidad' => '°C', 'grupo' => 'temp'],
        'temp_bajo' => ['etiqueta' => 'Temp. bajo', 'unidad' => '°C', 'grupo' => 'temp'],
        'hum_alto' => ['etiqueta' => 'Hum. alto', 'unidad' => '%', 'grupo' => 'hum'],
        'hum_medio' => ['etiqueta' => 'Hum. medio', 'unidad' => '%', 'grupo' => 'hum'],
        'hum_bajo' => ['etiqueta' => 'Hum. bajo', 'unidad' => '%', 'grupo' => 'hum'],
        'luminosity' => ['etiqueta' => 'Luminosidad', 'unidad' => 'lux', 'grupo' => 'lux'],
    ];

    /**
     * Devuelve series agregadas por intervalo para el rango pedido.
     *
     * @return array{desde:string,hasta:string,bucket_s:int,labels:array,series:array,stats:array,muestras:int}
     */
    public function para(Dispositivo $dispositivo, CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $desde = $desde->utc();
        $hasta = $hasta->utc();

        if ($hasta->lessThanOrEqualTo($desde)) {
            $hasta = $desde->addHour();
        }

        $bucket = $this->elegirBucket((int) $desde->diffInSeconds($hasta));
        $metricas = array_keys(self::METRICAS);

        $acumulado = [];
        $ultima = null;
        $ultimaTs = null;
        $total = 0;

        Lectura::query()
            ->where('dispositivo_id', $dispositivo->id)
            ->whereBetween('fecha_utc', [$desde, $hasta])
            ->select(array_merge(['id', 'fecha_utc'], $metricas))
            ->chunkById(2000, function ($filas) use (&$acumulado, &$ultima, &$ultimaTs, &$total, $bucket, $metricas) {
                foreach ($filas as $fila) {
                    $total++;
                    $ts = $fila->fecha_utc->timestamp;
                    $clave = intdiv($ts, $bucket) * $bucket;

                    $acumulado[$clave] ??= ['n' => 0, 'm' => []];
                    $acumulado[$clave]['n']++;

                    foreach ($metricas as $metrica) {
                        $valor = $fila->{$metrica};

                        if ($valor === null) {
                            continue;
                        }

                        $valor = (float) $valor;

                        if (! isset($acumulado[$clave]['m'][$metrica])) {
                            $acumulado[$clave]['m'][$metrica] = [
                                'suma' => 0.0,
                                'n' => 0,
                                'min' => $valor,
                                'max' => $valor,
                            ];
                        }

                        $slot = &$acumulado[$clave]['m'][$metrica];
                        $slot['suma'] += $valor;
                        $slot['n']++;
                        $slot['min'] = min($slot['min'], $valor);
                        $slot['max'] = max($slot['max'], $valor);
                        unset($slot);
                    }

                    if ($ultimaTs === null || $ts >= $ultimaTs) {
                        $ultimaTs = $ts;
                        $ultima = [];
                        foreach ($metricas as $metrica) {
                            $ultima[$metrica] = $fila->{$metrica};
                        }
                    }
                }
            });

        $inicio = intdiv($desde->timestamp, $bucket) * $bucket;
        $fin = $hasta->timestamp;

        $labels = [];
        $series = array_fill_keys($metricas, []);

        for ($ts = $inicio; $ts <= $fin; $ts += $bucket) {
            $labels[] = $this->etiqueta($ts, $bucket);

            $bloque = $acumulado[$ts] ?? null;

            foreach ($metricas as $metrica) {
                $valor = null;

                if ($bloque && isset($bloque['m'][$metrica]) && $bloque['m'][$metrica]['n'] > 0) {
                    $promedio = $bloque['m'][$metrica]['suma'] / $bloque['m'][$metrica]['n'];
                    $valor = $metrica === 'luminosity' ? round($promedio) : round($promedio, 2);
                }

                $series[$metrica][] = $valor;
            }
        }

        $stats = [];

        foreach ($metricas as $metrica) {
            $min = null;
            $max = null;
            $suma = 0.0;
            $n = 0;

            foreach ($acumulado as $bloque) {
                if (! isset($bloque['m'][$metrica])) {
                    continue;
                }

                $slot = $bloque['m'][$metrica];
                $min = $min === null ? $slot['min'] : min($min, $slot['min']);
                $max = $max === null ? $slot['max'] : max($max, $slot['max']);
                $suma += $slot['suma'];
                $n += $slot['n'];
            }

            $stats[$metrica] = [
                'min' => $min === null ? null : round($min, 2),
                'max' => $max === null ? null : round($max, 2),
                'avg' => $n > 0 ? round($suma / $n, 2) : null,
                'ultimo' => isset($ultima[$metrica]) ? (float) $ultima[$metrica] : null,
            ];
        }

        return [
            'desde' => $desde->toIso8601String(),
            'hasta' => $hasta->toIso8601String(),
            'bucket_s' => $bucket,
            'labels' => $labels,
            'series' => $series,
            'stats' => $stats,
            'muestras' => $total,
        ];
    }

    private function elegirBucket(int $segundos): int
    {
        $bucket = match (true) {
            $segundos <= 12 * 3600 => 600,
            $segundos <= 48 * 3600 => 1800,
            $segundos <= 8 * 86400 => 3600,
            $segundos <= 35 * 86400 => 21600,
            $segundos <= 120 * 86400 => 43200,
            default => 86400,
        };

        while ($segundos / $bucket > 2000) {
            $bucket *= 2;
        }

        return $bucket;
    }

    private function etiqueta(int $timestamp, int $bucket): string
    {
        $fecha = Carbon::createFromTimestampUTC($timestamp)
            ->setTimezone(config('sensor.display_timezone'));

        return $bucket >= 86400 ? $fecha->format('d/m') : $fecha->format('d/m H:i');
    }
}
