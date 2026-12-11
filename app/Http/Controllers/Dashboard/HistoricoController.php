<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Dispositivo;
use App\Services\SeriesService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoricoController extends Controller
{
    private const RANGOS = [
        '6h' => 6,
        '24h' => 24,
        '7d' => 168,
        '30d' => 720,
        '90d' => 2160,
        '1a' => 8760,
    ];

    public function index(Request $request, SeriesService $series): View
    {
        $dispositivos = Dispositivo::orderBy('device_id')->get();

        $seleccionado = $dispositivos->firstWhere('id', (int) $request->query('dispositivo'))
            ?? $dispositivos->first();

        $rango = (string) $request->query('rango', '24h');

        if (! array_key_exists($rango, self::RANGOS)) {
            $rango = '24h';
        }

        $hasta = CarbonImmutable::now('UTC');
        $desde = $hasta->subHours(self::RANGOS[$rango]);

        $datos = $seleccionado
            ? $series->para($seleccionado, $desde, $hasta)
            : null;

        $metricas = $seleccionado ? $series->metricasPara($seleccionado) : [];

        return view('dashboard.historico', compact(
            'dispositivos',
            'seleccionado',
            'rango',
            'datos',
            'metricas',
            'desde',
            'hasta',
        ));
    }
}
