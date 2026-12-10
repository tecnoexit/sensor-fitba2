<?php

namespace App\Services;

use App\Exceptions\IngestaException;
use App\Models\Dispositivo;
use App\Models\Lectura;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class IngestaService
{
    public function __construct(
        private readonly EventosService $eventos,
        private readonly AlertasService $alertas,
    ) {
    }

    /**
     * Procesa un payload de la sonda.
     *
     * @return array{insertadas:int,duplicadas:int,device_id:string}
     */
    public function procesar(array $payload, ?string $clave): array
    {
        $deviceId = $payload['device_id'] ?? null;

        if (! is_string($deviceId) || trim($deviceId) === '') {
            throw new IngestaException('Falta device_id o es inválido.', 422);
        }

        $deviceId = trim($deviceId);

        $dispositivo = Dispositivo::where('device_id', $deviceId)->first();

        if (! $dispositivo) {
            throw new IngestaException('Dispositivo desconocido.', 404);
        }

        if (! $dispositivo->activo) {
            throw new IngestaException('Dispositivo inactivo.', 403);
        }

        if (! $dispositivo->claveApiValida($clave)) {
            throw new IngestaException('API key inválida.', 401);
        }

        $readings = $payload['sensor_readings'] ?? null;

        // Tolerar que se envíe un objeto en lugar de un array.
        if (is_array($readings) && isset($readings['estrato_alto'])) {
            $readings = [$readings];
        }

        if (! is_array($readings) || $readings === []) {
            throw new IngestaException('sensor_readings está vacío o es inválido.', 422);
        }

        $maximo = (int) config('sensor.max_readings_per_request', 50);
        $readings = array_slice($readings, 0, $maximo);

        $insertadas = 0;
        $duplicadas = 0;
        $ultima = null;

        foreach ($readings as $reading) {
            if (! is_array($reading)) {
                throw new IngestaException('Una de las lecturas no es un objeto válido.', 422);
            }

            $hash = hash(
                'sha256',
                $dispositivo->device_id.'|'.json_encode($reading, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
            );

            if (Lectura::where('dispositivo_id', $dispositivo->id)->where('lectura_hash', $hash)->exists()) {
                $duplicadas++;

                continue;
            }

            $anterior = Lectura::where('dispositivo_id', $dispositivo->id)
                ->orderByDesc('fecha_utc')
                ->first();

            $fecha = now('UTC');
            $datos = $this->mapear($reading, $fecha, $hash);

            try {
                $lectura = DB::transaction(function () use ($dispositivo, $datos, $anterior) {
                    $lectura = $dispositivo->lecturas()->create($datos);

                    if ($anterior) {
                        $this->eventos->registrar($dispositivo, $lectura, $anterior);
                    }

                    $this->alertas->evaluarLectura($dispositivo, $lectura, $anterior);

                    return $lectura;
                });
            } catch (QueryException $e) {
                // Carrera con otro reintento simultáneo: el hash ya existe.
                if (str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), 'UNIQUE')) {
                    $duplicadas++;

                    continue;
                }

                throw $e;
            }

            $insertadas++;
            $ultima = $lectura;
        }

        $dispositivo->forceFill([
            'ultimo_contacto_utc' => now('UTC'),
            'ultima_lectura_utc' => $ultima?->fecha_utc ?? $dispositivo->ultima_lectura_utc,
            'firmware_version' => $ultima?->firmware_version ?: $dispositivo->firmware_version,
        ])->save();

        return [
            'insertadas' => $insertadas,
            'duplicadas' => $duplicadas,
            'device_id' => $dispositivo->device_id,
        ];
    }

    private function mapear(array $reading, CarbonInterface $fecha, string $hash): array
    {
        $diag = is_array($reading['diagnostics'] ?? null) ? $reading['diagnostics'] : [];
        $luz = is_array($reading['light_sensor'] ?? null) ? $reading['light_sensor'] : [];

        $num = static fn ($valor) => is_numeric($valor) ? (float) $valor : null;
        $entero = static fn ($valor) => is_numeric($valor) ? (int) $valor : null;

        $estrato = static fn (string $nivel) => is_array($reading['estrato_'.$nivel] ?? null)
            ? $reading['estrato_'.$nivel]
            : [];

        $alto = $estrato('alto');
        $medio = $estrato('medio');
        $bajo = $estrato('bajo');

        return [
            'fecha_utc' => $fecha,
            'lectura_hash' => $hash,

            'uptime_s' => $entero($diag['uptime_s'] ?? $reading['uptime_s'] ?? $reading['timestamp'] ?? null),
            'boot_count' => $entero($diag['boot_count'] ?? null),

            'temp_alto' => $num($alto['temperature'] ?? null),
            'hum_alto' => $num($alto['humidity'] ?? null),
            'temp_medio' => $num($medio['temperature'] ?? null),
            'hum_medio' => $num($medio['humidity'] ?? null),
            'temp_bajo' => $num($bajo['temperature'] ?? null),
            'hum_bajo' => $num($bajo['humidity'] ?? null),

            'luminosity' => $entero($reading['luminosity'] ?? null),
            'infrared' => $entero($reading['infrared'] ?? null),
            'full_spectrum' => $entero($reading['full_spectrum'] ?? null),
            'luz_saturado' => isset($luz['saturated']) ? (bool) $luz['saturated'] : null,
            'luz_ganancia' => $entero($luz['gain'] ?? null),
            'luz_integracion_dms' => $entero($luz['integration'] ?? null),
            'luz_escala' => $num($luz['scale'] ?? null),

            'firmware_version' => isset($diag['firmware']) ? substr((string) $diag['firmware'], 0, 16) : null,
            'reset_reason' => isset($diag['reset_reason']) ? substr((string) $diag['reset_reason'], 0, 16) : null,
            'free_heap' => $entero($diag['free_heap'] ?? null),
            'min_free_heap' => $entero($diag['min_free_heap'] ?? null),
            'rssi' => $entero($diag['rssi'] ?? null),

            'cnt_power_on' => $entero($diag['power_on'] ?? null),
            'cnt_brownout' => $entero($diag['brownout'] ?? null),
            'cnt_crash_panic' => $entero($diag['crash_panic'] ?? null),
            'cnt_wdt_reset' => $entero($diag['wdt_reset'] ?? null),
            'cnt_sw_reset' => $entero($diag['sw_reset'] ?? null),
            'cnt_upload_ok' => $entero($diag['upload_ok'] ?? null),
            'cnt_upload_fail' => $entero($diag['upload_fail'] ?? null),
            'cnt_read_ok' => $entero($diag['read_ok'] ?? null),
            'cnt_read_fail' => $entero($diag['read_fail'] ?? null),

            'payload_json' => $reading,
        ];
    }
}
