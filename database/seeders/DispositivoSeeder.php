<?php

namespace Database\Seeders;

use App\Models\Dispositivo;
use Illuminate\Database\Seeder;

class DispositivoSeeder extends Seeder
{
    public function run(): void
    {
        $deviceId = 'estratos_01';

        if (Dispositivo::where('device_id', $deviceId)->exists()) {
            $this->command?->warn("El dispositivo {$deviceId} ya existe; no se modificó.");

            return;
        }

        $clave = (string) env('SENSOR_DEMO_API_KEY', 'clave-demo-123456');

        $dispositivo = new Dispositivo([
            'device_id' => $deviceId,
            'nombre' => 'Sonda invernadero',
            'ubicacion' => 'Invernadero principal',
            'intervalo_sugerido_s' => 600,
            'offline_minutos' => 30,
            'umbral_temp_min' => 5,
            'umbral_temp_max' => 40,
            'umbral_hum_min' => 25,
            'umbral_hum_max' => 90,
            'notas' => 'Dispositivo de ejemplo creado por el seeder.',
        ]);

        $dispositivo->activo = true;
        $dispositivo->asignarClave($clave);
        $dispositivo->save();

        $this->command?->info("Dispositivo {$deviceId} creado. API key de demo: {$clave}");
    }
}
