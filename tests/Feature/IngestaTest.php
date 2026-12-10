<?php

namespace Tests\Feature;

use App\Models\Dispositivo;
use App\Models\Lectura;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngestaTest extends TestCase
{
    use RefreshDatabase;

    private function dispositivo(): Dispositivo
    {
        $dispositivo = new Dispositivo([
            'device_id' => 'estratos_01',
            'nombre' => 'Sonda de prueba',
            'intervalo_sugerido_s' => 600,
            'offline_minutos' => 30,
        ]);
        $dispositivo->activo = true;
        $dispositivo->asignarClave('clave-de-prueba-123');
        $dispositivo->save();

        return $dispositivo;
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'device_id' => 'estratos_01',
            'api_key' => 'clave-de-prueba-123',
            'sensor_readings' => [[
                'estrato_alto' => ['temperature' => 24.5, 'humidity' => 61.2],
                'estrato_medio' => ['temperature' => 22.1, 'humidity' => 65.4],
                'estrato_bajo' => ['temperature' => 20.8, 'humidity' => 70.1],
                'luminosity' => 12000,
                'infrared' => 2100,
                'full_spectrum' => 14100,
                'light_sensor' => ['saturated' => false, 'gain' => 16, 'integration' => 1010, 'scale' => 1.0],
                'timestamp' => 3600,
                'diagnostics' => [
                    'firmware' => '3.0.0',
                    'reset_reason' => 'POWERON',
                    'boot_count' => 1,
                    'power_on' => 1,
                    'brownout' => 0,
                    'crash_panic' => 0,
                    'wdt_reset' => 0,
                    'sw_reset' => 0,
                    'upload_ok' => 1,
                    'upload_fail' => 0,
                    'read_ok' => 1,
                    'read_fail' => 0,
                    'free_heap' => 180000,
                    'min_free_heap' => 170000,
                    'rssi' => -60,
                ],
            ]],
        ], $extra);
    }

    public function test_recibe_y_guarda_una_lectura(): void
    {
        $this->dispositivo();

        $this->postJson('/api/recibir', $this->payload())
            ->assertOk()
            ->assertJson(['ok' => true, 'insertadas' => 1, 'duplicadas' => 0]);

        $this->assertSame(1, Lectura::count());

        $lectura = Lectura::first();
        $this->assertSame(24.5, $lectura->temp_alto);
        $this->assertSame(61.2, $lectura->hum_alto);
        $this->assertSame(12000, $lectura->luminosity);
        $this->assertSame(3600, $lectura->uptime_s);
        $this->assertSame('3.0.0', $lectura->firmware_version);
    }

    public function test_es_idempotente_ante_reintentos(): void
    {
        $this->dispositivo();

        $this->postJson('/api/recibir', $this->payload())->assertOk();
        $this->postJson('/api/recibir', $this->payload())
            ->assertOk()
            ->assertJson(['insertadas' => 0, 'duplicadas' => 1]);

        $this->assertSame(1, Lectura::count());
    }

    public function test_rechaza_clave_invalida(): void
    {
        $this->dispositivo();

        $payload = $this->payload(['api_key' => 'clave-incorrecta']);

        $this->postJson('/api/recibir', $payload)->assertStatus(401);
        $this->assertSame(0, Lectura::count());
    }

    public function test_rechaza_dispositivo_desconocido(): void
    {
        $payload = $this->payload(['device_id' => 'no-existe']);

        $this->postJson('/api/recibir', $payload)->assertStatus(404);
    }

    public function test_acepta_api_key_por_header(): void
    {
        $this->dispositivo();

        $payload = $this->payload();
        unset($payload['api_key']);

        $this->postJson('/api/recibir', $payload, ['X-API-Key' => 'clave-de-prueba-123'])
            ->assertOk()
            ->assertJson(['insertadas' => 1]);
    }

    public function test_registra_eventos_por_delta_de_contadores(): void
    {
        $this->dispositivo();

        $this->postJson('/api/recibir', $this->payload())->assertOk();

        $segundo = $this->payload();
        $segundo['sensor_readings'][0]['diagnostics']['power_on'] = 2;
        $segundo['sensor_readings'][0]['diagnostics']['crash_panic'] = 1;

        $this->postJson('/api/recibir', $segundo)->assertOk();

        $this->assertDatabaseHas('eventos_sistema', ['tipo' => 'power_on', 'cantidad' => 1]);
        $this->assertDatabaseHas('eventos_sistema', ['tipo' => 'crash', 'cantidad' => 1]);
    }
}
