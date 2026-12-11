<?php

namespace Tests\Feature;

use App\Models\Dispositivo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function dispositivo(): Dispositivo
    {
        $dispositivo = new Dispositivo([
            'device_id' => 'estratos_01',
            'nombre' => 'Sonda de prueba',
        ]);
        $dispositivo->activo = true;
        $dispositivo->asignarClave('clave-de-prueba-123');
        $dispositivo->save();

        return $dispositivo;
    }

    private function dispositivoExterior(): Dispositivo
    {
        $dispositivo = new Dispositivo([
            'device_id' => 'exterior_01',
            'tipo' => Dispositivo::TIPO_EXTERIOR,
            'nombre' => 'Estación exterior de prueba',
        ]);
        $dispositivo->activo = true;
        $dispositivo->asignarClave('clave-exterior-123');
        $dispositivo->save();

        return $dispositivo;
    }

    public function test_exterior_responde_sin_estaciones(): void
    {
        $this->get('/exterior')->assertOk()->assertSee('Estación exterior');
    }

    public function test_exterior_responde_con_estacion(): void
    {
        $this->dispositivoExterior();

        $this->get('/exterior')
            ->assertOk()
            ->assertSee('exterior_01')
            ->assertSee('Sin lecturas en el período');
    }

    public function test_exterior_exporta_csv(): void
    {
        $dispositivo = $this->dispositivoExterior();

        $respuesta = $this->get('/exterior/'.$dispositivo->id.'/export?rango=24h');

        $respuesta->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString('temp_ambiente', $respuesta->streamedContent());
    }

    public function test_resumen_responde(): void
    {
        $this->get('/')->assertOk()->assertSee('Resumen');
    }

    public function test_historico_responde(): void
    {
        $this->dispositivo();

        $this->get('/historico')->assertOk()->assertSee('Histórico');
    }

    public function test_salud_responde(): void
    {
        $this->dispositivo();

        $this->get('/salud')->assertOk()->assertSee('Salud');
    }

    public function test_alertas_responde(): void
    {
        $this->get('/alertas')->assertOk()->assertSee('Alertas');
    }

    public function test_dispositivos_responde(): void
    {
        $this->get('/dispositivos')->assertOk()->assertSee('Sondas registradas');
    }

    public function test_api_live_responde(): void
    {
        $this->dispositivo();

        $this->getJson('/api/live')
            ->assertOk()
            ->assertJson(['ok' => true])
            ->assertJsonPath('resumen.dispositivos', 1);
    }
}
