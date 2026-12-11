<?php

namespace Tests\Feature;

use App\Models\Dispositivo;
use App\Models\Lectura;
use App\Models\LecturaExterior;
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

    private function dispositivoExterior(): Dispositivo
    {
        $dispositivo = new Dispositivo([
            'device_id' => 'exterior_01',
            'tipo' => Dispositivo::TIPO_EXTERIOR,
            'nombre' => 'Estación exterior de prueba',
            'intervalo_sugerido_s' => 60,
            'offline_minutos' => 5,
        ]);
        $dispositivo->activo = true;
        $dispositivo->asignarClave('clave-exterior-123');
        $dispositivo->save();

        return $dispositivo;
    }

    private function payloadExterior(array $extra = []): array
    {
        return array_merge([
            'device_id' => 'exterior_01',
            'api_key' => 'clave-exterior-123',
            'sensor_readings' => [[
                'ambient' => ['temperature' => 23.4, 'humidity' => 67.2],
                'luminosity' => 1240,
                'infrared' => 48,
                'full_spectrum' => 327,
                'light_sensor' => ['saturated' => false, 'gain' => 16, 'integration' => 1010, 'scale' => 1.0],
                'timestamp' => 172800,
                'uptime_s' => 172800,
                'diagnostics' => [
                    'firmware' => '1.0.0',
                    'reset_reason' => 'POWERON',
                    'boot_count' => 42,
                    'power_on' => 12,
                    'brownout' => 1,
                    'crash_panic' => 0,
                    'wdt_reset' => 1,
                    'sw_reset' => 3,
                    'upload_ok' => 40,
                    'upload_fail' => 2,
                    'read_ok' => 42,
                    'read_fail' => 0,
                    'free_heap' => 187232,
                    'min_free_heap' => 171000,
                    'rssi' => -61,
                ],
            ]],
        ], $extra);
    }

    public function test_recibe_y_guarda_una_lectura_de_estacion_exterior(): void
    {
        $this->dispositivoExterior();

        $this->postJson('/api/recibir', $this->payloadExterior())
            ->assertOk()
            ->assertJson(['ok' => true, 'device_id' => 'exterior_01', 'insertadas' => 1, 'duplicadas' => 0]);

        $this->assertSame(1, LecturaExterior::count());
        $this->assertSame(0, Lectura::count());

        $lectura = LecturaExterior::first();
        $this->assertSame(23.4, $lectura->temp_ambiente);
        $this->assertSame(67.2, $lectura->hum_ambiente);
        $this->assertSame(1240, $lectura->luminosity);
        $this->assertSame(48, $lectura->infrared);
        $this->assertSame(327, $lectura->full_spectrum);
        $this->assertSame(172800, $lectura->uptime_s);
        $this->assertSame('1.0.0', $lectura->firmware_version);
        $this->assertEqualsWithDelta(48 / 327, $lectura->ratioIr(), 0.0001);
    }

    public function test_estacion_exterior_es_idempotente(): void
    {
        $this->dispositivoExterior();

        $this->postJson('/api/recibir', $this->payloadExterior())->assertOk();
        $this->postJson('/api/recibir', $this->payloadExterior())
            ->assertOk()
            ->assertJson(['insertadas' => 0, 'duplicadas' => 1]);

        $this->assertSame(1, LecturaExterior::count());
    }

    public function test_estacion_exterior_descarta_ambiente_fuera_de_rango(): void
    {
        $this->dispositivoExterior();

        $payload = $this->payloadExterior();
        $payload['sensor_readings'][0]['ambient'] = ['temperature' => 200, 'humidity' => -5];

        $this->postJson('/api/recibir', $payload)->assertOk();

        $lectura = LecturaExterior::first();
        $this->assertNull($lectura->temp_ambiente);
        $this->assertNull($lectura->hum_ambiente);
    }

    public function test_los_tipos_de_payload_no_se_mezclan(): void
    {
        $this->dispositivo();

        $this->postJson('/api/recibir', $this->payloadExterior([
            'device_id' => 'estratos_01',
            'api_key' => 'clave-de-prueba-123',
        ]))
            ->assertOk()
            ->assertJson(['insertadas' => 1]);

        // El equipo de estratos guarda la lectura igual, pero sin datos de ambiente.
        $this->assertSame(1, Lectura::count());
        $this->assertSame(0, LecturaExterior::count());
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
