<?php

namespace App\Console\Commands;

use App\Models\Dispositivo;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CrearDispositivo extends Command
{
    protected $signature = 'sensor:crear-dispositivo
        {device_id : Identificador que envía la sonda}
        {--tipo=estratos : Tipo de equipo: estratos o exterior}
        {--nombre= : Nombre legible}
        {--ubicacion= : Ubicación física}
        {--clave= : API key a usar (si se omite se genera una)}';

    protected $description = 'Crea una sonda y muestra la API key para configurarla en el firmware.';

    public function handle(): int
    {
        $deviceId = trim((string) $this->argument('device_id'));

        if ($deviceId === '' || ! preg_match('/^[A-Za-z0-9._:-]+$/', $deviceId)) {
            $this->error('device_id inválido. Usá letras, números, punto, guion, guion bajo o dos puntos.');

            return self::FAILURE;
        }

        if (Dispositivo::where('device_id', $deviceId)->exists()) {
            $this->error("Ya existe un dispositivo con device_id = {$deviceId}.");

            return self::FAILURE;
        }

        $clave = (string) ($this->option('clave') ?: Str::random(40));

        if (strlen($clave) < 8) {
            $this->error('La clave debe tener al menos 8 caracteres.');

            return self::FAILURE;
        }

        $tipo = (string) $this->option('tipo');

        if (! array_key_exists($tipo, Dispositivo::TIPOS)) {
            $this->error('Tipo inválido. Usá "estratos" o "exterior".');

            return self::FAILURE;
        }

        $dispositivo = new Dispositivo([
            'device_id' => $deviceId,
            'tipo' => $tipo,
            'nombre' => $this->option('nombre') ?: $deviceId,
            'ubicacion' => $this->option('ubicacion'),
            'intervalo_sugerido_s' => $tipo === Dispositivo::TIPO_EXTERIOR ? 60 : 600,
            'offline_minutos' => (int) config('sensor.offline_minutes_default', 5),
        ]);

        $dispositivo->activo = true;
        $dispositivo->asignarClave($clave);
        $dispositivo->save();

        $this->newLine();
        $this->info('Dispositivo creado correctamente.');
        $this->line('  device_id : '.$dispositivo->device_id);
        $this->line('  tipo      : '.$dispositivo->tipo);
        $this->line('  API key   : '.$clave);
        $this->newLine();
        $this->warn('Guardá la API key ahora: no se vuelve a mostrar (en la base solo queda el hash).');

        return self::SUCCESS;
    }
}
