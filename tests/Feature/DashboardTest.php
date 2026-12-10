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
