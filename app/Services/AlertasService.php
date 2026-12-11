<?php

namespace App\Services;

use App\Models\Alerta;
use App\Models\Dispositivo;
use App\Models\Lectura;
use App\Models\LecturaExterior;

class AlertasService
{
    /**
     * Evalúa una lectura de tres estratos contra los umbrales del dispositivo.
     * Solo crea una alerta cuando el valor cruza el umbral (evita repetir).
     */
    public function evaluarLectura(Dispositivo $dispositivo, Lectura $lectura, ?Lectura $anterior = null): void
    {
        foreach (['alto', 'medio', 'bajo'] as $estrato) {
            $this->evaluarVariable(
                $dispositivo,
                $lectura,
                'temp_'.$estrato,
                'temp_alta_'.$estrato,
                'warning',
                $dispositivo->umbral_temp_max,
                'alta',
                '°C',
                'Temperatura estrato '.$estrato,
                $anterior?->{'temp_'.$estrato},
            );

            $this->evaluarVariable(
                $dispositivo,
                $lectura,
                'temp_'.$estrato,
                'temp_baja_'.$estrato,
                'warning',
                $dispositivo->umbral_temp_min,
                'baja',
                '°C',
                'Temperatura estrato '.$estrato,
                $anterior?->{'temp_'.$estrato},
            );

            $this->evaluarVariable(
                $dispositivo,
                $lectura,
                'hum_'.$estrato,
                'hum_alta_'.$estrato,
                'warning',
                $dispositivo->umbral_hum_max,
                'alta',
                '%',
                'Humedad estrato '.$estrato,
                $anterior?->{'hum_'.$estrato},
            );

            $this->evaluarVariable(
                $dispositivo,
                $lectura,
                'hum_'.$estrato,
                'hum_baja_'.$estrato,
                'warning',
                $dispositivo->umbral_hum_min,
                'baja',
                '%',
                'Humedad estrato '.$estrato,
                $anterior?->{'hum_'.$estrato},
            );
        }

        $this->evaluarLuzYSenal($dispositivo, $lectura);
    }

    /**
     * Evalúa una lectura de la estación exterior (ambiente).
     */
    public function evaluarLecturaExterior(Dispositivo $dispositivo, LecturaExterior $lectura, ?LecturaExterior $anterior = null): void
    {
        $this->evaluarVariable(
            $dispositivo,
            $lectura,
            'temp_ambiente',
            'temp_alta_ambiente',
            'warning',
            $dispositivo->umbral_temp_max,
            'alta',
            '°C',
            'Temperatura ambiente',
            $anterior?->temp_ambiente,
        );

        $this->evaluarVariable(
            $dispositivo,
            $lectura,
            'temp_ambiente',
            'temp_baja_ambiente',
            'warning',
            $dispositivo->umbral_temp_min,
            'baja',
            '°C',
            'Temperatura ambiente',
            $anterior?->temp_ambiente,
        );

        $this->evaluarVariable(
            $dispositivo,
            $lectura,
            'hum_ambiente',
            'hum_alta_ambiente',
            'warning',
            $dispositivo->umbral_hum_max,
            'alta',
            '%',
            'Humedad ambiente',
            $anterior?->hum_ambiente,
        );

        $this->evaluarVariable(
            $dispositivo,
            $lectura,
            'hum_ambiente',
            'hum_baja_ambiente',
            'warning',
            $dispositivo->umbral_hum_min,
            'baja',
            '%',
            'Humedad ambiente',
            $anterior?->hum_ambiente,
        );

        $this->evaluarLuzYSenal($dispositivo, $lectura);
    }

    /**
     * Alertas comunes a ambos tipos de equipo: luz saturada y señal WiFi.
     */
    private function evaluarLuzYSenal(Dispositivo $dispositivo, Lectura|LecturaExterior $lectura): void
    {
        if ($lectura->luz_saturado === true) {
            $this->crear(
                $dispositivo,
                'luz_saturada',
                'warning',
                'Sensor de luz saturado',
                'El canal de luz llegó a su máximo: la lectura de lux puede ser poco confiable.',
            );
        } elseif ($lectura->luz_saturado === false) {
            $this->resolver($dispositivo, 'luz_saturada');
        }

        if ($lectura->rssi !== null) {
            if ($lectura->rssi <= -85) {
                $this->crear(
                    $dispositivo,
                    'rssi_bajo',
                    'warning',
                    'Señal WiFi débil',
                    sprintf('RSSI de %d dBm (umbral -85 dBm). Revisar la antena o la distancia al router.', $lectura->rssi),
                    (float) $lectura->rssi,
                    -85,
                );
            } else {
                $this->resolver($dispositivo, 'rssi_bajo');
            }
        }
    }

    /**
     * Recorre los dispositivos activos y genera/resuelve alertas de
     * conectividad. Se ejecuta desde el scheduler cada minuto.
     */
    public function evaluarOffline(): array
    {
        $creadas = 0;

        Dispositivo::where('activo', true)->get()->each(function (Dispositivo $dispositivo) use (&$creadas) {
            $minutos = $dispositivo->offline_minutos ?: (int) config('sensor.offline_minutes_default', 5);
            $equipo = $dispositivo->esExterior() ? 'Estación' : 'Sonda';

            if (! $dispositivo->ultima_lectura_utc) {
                if ($this->crear(
                    $dispositivo,
                    'sin_datos',
                    'warning',
                    $equipo.' sin lecturas',
                    'Todavía no se recibió ninguna lectura de este equipo.',
                )) {
                    $creadas++;
                }

                $this->resolver($dispositivo, 'offline');

                return;
            }

            $sinContacto = $dispositivo->ultima_lectura_utc->diffInMinutes(now('UTC'), true);

            if ($sinContacto > $minutos) {
                if ($this->crear(
                    $dispositivo,
                    'offline',
                    'critical',
                    $equipo.' fuera de línea',
                    sprintf('Sin lecturas hace %d minutos (umbral %d min).', (int) $sinContacto, $minutos),
                    null,
                    (float) $minutos,
                )) {
                    $creadas++;
                }

                $this->resolver($dispositivo, 'sin_datos');

                return;
            }

            $this->resolver($dispositivo, 'offline');
            $this->resolver($dispositivo, 'sin_datos');
        });

        return ['creadas' => $creadas];
    }

    private function evaluarVariable(
        Dispositivo $dispositivo,
        Lectura|LecturaExterior $lectura,
        string $campo,
        string $tipo,
        string $severidad,
        ?float $umbral,
        string $condicion,
        string $unidad,
        string $etiqueta,
        ?float $anterior = null,
    ): void {
        if ($umbral === null) {
            return;
        }

        $valor = $lectura->{$campo};

        if ($valor === null) {
            return;
        }

        $fuera = $condicion === 'alta' ? $valor > $umbral : $valor < $umbral;
        $antesFuera = $anterior !== null && ($condicion === 'alta' ? $anterior > $umbral : $anterior < $umbral);

        if ($fuera && ! $antesFuera) {
            $this->crear(
                $dispositivo,
                $tipo,
                $severidad,
                $etiqueta.' '.($condicion === 'alta' ? 'alta' : 'baja'),
                sprintf(
                    '%s: %.1f %s (umbral %s %.1f %s).',
                    $etiqueta,
                    $valor,
                    $unidad,
                    $condicion === 'alta' ? '>' : '<',
                    $umbral,
                    $unidad,
                ),
                $valor,
                $umbral,
            );
        }

        if (! $fuera) {
            $this->resolver($dispositivo, $tipo);
        }
    }

    private function crear(
        Dispositivo $dispositivo,
        string $tipo,
        string $severidad,
        string $titulo,
        string $mensaje,
        ?float $valor = null,
        ?float $umbral = null,
    ): bool {
        $yaExiste = $dispositivo->alertas()
            ->where('tipo', $tipo)
            ->where('resuelta', false)
            ->exists();

        if ($yaExiste) {
            return false;
        }

        $dispositivo->alertas()->create([
            'tipo' => $tipo,
            'severidad' => $severidad,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'valor' => $valor,
            'umbral' => $umbral,
            'fecha_utc' => now('UTC'),
            'resuelta' => false,
        ]);

        return true;
    }

    public function resolver(Dispositivo $dispositivo, string $tipo): void
    {
        $dispositivo->alertas()
            ->where('tipo', $tipo)
            ->where('resuelta', false)
            ->update([
                'resuelta' => true,
                'resuelta_utc' => now('UTC'),
            ]);
    }
}
