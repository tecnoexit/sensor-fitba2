<?php

namespace App\Console\Commands;

use App\Models\Dispositivo;
use App\Models\EventoSistema;
use App\Models\Lectura;
use App\Services\AlertasService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class Demo extends Command
{
    protected $signature = 'sensor:demo
        {device? : device_id de la sonda}
        {--days=2 : Días de datos a generar}
        {--force : Permite ejecutarlo en producción (inserta datos falsos)}';

    protected $description = 'Genera lecturas de demostración para ver el dashboard sin hardware.';

    public function handle(AlertasService $alertas): int
    {
        if (app()->environment('production') && ! $this->option('force')) {
            $this->error('En producción este comando inserta datos falsos. Usá --force si es intencional.');

            return self::FAILURE;
        }

        $dispositivo = $this->argument('device')
            ? Dispositivo::where('device_id', $this->argument('device'))->first()
            : Dispositivo::orderBy('id')->first();

        if (! $dispositivo) {
            $this->error('No hay dispositivos. Ejecutá `php artisan db:seed` o creá uno desde el panel.');

            return self::FAILURE;
        }

        $dias = max(1, (int) $this->option('days'));
        $ahora = CarbonImmutable::now('UTC')->startOfMinute();
        $inicio = $ahora->subDays($dias);
        $paso = 600;
        $n = 0;

        $this->info("Generando lecturas para {$dispositivo->device_id} (últimos {$dias} días)...");

        for ($t = $inicio->timestamp; $t <= $ahora->timestamp; $t += $paso) {
            $fecha = CarbonImmutable::createFromTimestampUTC($t);
            $hora = (int) $fecha->format('G') + ((int) $fecha->format('i')) / 60;

            $ciclo = sin((($hora - 9) / 24) * 2 * M_PI);
            $base = 19 + 5.5 * $ciclo;

            $tempAlto = round($base + 1.8 + random_int(-3, 3) / 10, 1);
            $tempMedio = round($base + random_int(-3, 3) / 10, 1);
            $tempBajo = round($base - 1.4 + random_int(-3, 3) / 10, 1);

            $humBase = 70 - 9 * $ciclo;
            $humAlto = round(min(100, max(0, $humBase - 3 + random_int(-3, 3))), 1);
            $humMedio = round(min(100, max(0, $humBase + random_int(-3, 3))), 1);
            $humBajo = round(min(100, max(0, $humBase + 2 + random_int(-3, 3))), 1);

            $lux = (int) round(max(0, sin((($hora - 6) / 12) * M_PI) * 30000 + random_int(-500, 500)));
            $infrared = (int) max(0, round($lux * 0.18));
            $fullSpectrum = min(65535, $lux + $infrared);

            $transcurrido = $t - $inicio->timestamp;
            $boots = 1 + intdiv($transcurrido, 3 * 86400);
            $uptime = $transcurrido % (3 * 86400);

            $lectura = Lectura::firstOrCreate(
                [
                    'dispositivo_id' => $dispositivo->id,
                    'lectura_hash' => hash('sha256', $dispositivo->device_id.'|demo|'.$t),
                ],
                [
                    'fecha_utc' => $fecha,
                    'uptime_s' => $uptime,
                'boot_count' => $boots,
                'temp_alto' => $tempAlto,
                'hum_alto' => $humAlto,
                'temp_medio' => $tempMedio,
                'hum_medio' => $humMedio,
                'temp_bajo' => $tempBajo,
                'hum_bajo' => $humBajo,
                'luminosity' => $lux,
                'infrared' => $infrared,
                'full_spectrum' => $fullSpectrum,
                'luz_saturado' => false,
                'luz_ganancia' => 16,
                'luz_integracion_dms' => 1010,
                'luz_escala' => 1.0,
                'firmware_version' => '3.0.0',
                'reset_reason' => 'POWERON',
                'free_heap' => random_int(170000, 190000),
                'min_free_heap' => 160000,
                'rssi' => random_int(-72, -55),
                'cnt_power_on' => $boots - 1,
                'cnt_brownout' => intdiv($boots, 4),
                'cnt_crash_panic' => intdiv($boots, 25),
                'cnt_wdt_reset' => intdiv($boots, 40),
                'cnt_sw_reset' => intdiv($boots, 10),
                'cnt_upload_ok' => $n,
                'cnt_upload_fail' => intdiv($n, 80),
                'cnt_read_ok' => $n,
                'cnt_read_fail' => 0,
                'payload_json' => ['origen' => 'demo'],
                ],
            );

            if ($lectura->wasRecentlyCreated) {
                $n++;
            }
        }

        // Eventos de ejemplo para la vista de salud
        for ($i = 1; $i <= $dias; $i++) {
            $fecha = $ahora->subDays($i)->setTime(3, 0);
            $tipo = $i % 7 === 0 ? 'crash' : ($i % 4 === 0 ? 'brownout' : 'power_on');

            EventoSistema::firstOrCreate([
                'dispositivo_id' => $dispositivo->id,
                'fecha_utc' => $fecha,
                'tipo' => $tipo,
            ], [
                'cantidad' => 1,
                'reset_reason' => 'POWERON',
                'boot_count' => 1,
                'detalle' => 'Evento generado por el comando de demostración',
            ]);
        }

        $dispositivo->forceFill([
            'ultima_lectura_utc' => $ahora,
            'ultimo_contacto_utc' => $ahora,
            'firmware_version' => '3.0.0',
        ])->save();

        $ultima = Lectura::where('dispositivo_id', $dispositivo->id)
            ->orderByDesc('fecha_utc')
            ->first();

        if ($ultima) {
            $alertas->evaluarLectura($dispositivo, $ultima, null);
        }

        $this->newLine();
        $this->info("Listo: {$n} lecturas nuevas y {$dias} eventos para {$dispositivo->device_id}.");

        return self::SUCCESS;
    }
}
