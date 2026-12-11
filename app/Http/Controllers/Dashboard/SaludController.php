<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Alerta;
use App\Models\Dispositivo;
use App\Models\EventoSistema;
use App\Support\Fmt;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaludController extends Controller
{
    public function index(Request $request): View
    {
        $dispositivos = Dispositivo::with(['ultimaLectura', 'ultimaLecturaExterior'])
            ->orderBy('device_id')
            ->get();

        $seleccionado = $dispositivos->firstWhere('id', (int) $request->query('dispositivo'))
            ?? $dispositivos->first();

        $lectura = $seleccionado?->lecturaReciente();

        $eventos = $seleccionado
            ? EventoSistema::where('dispositivo_id', $seleccionado->id)
                ->orderByDesc('fecha_utc')
                ->limit(60)
                ->get()
            : collect();

        $alertas = $seleccionado
            ? Alerta::where('dispositivo_id', $seleccionado->id)
                ->where('resuelta', false)
                ->orderByDesc('fecha_utc')
                ->get()
            : collect();

        $inicio = CarbonImmutable::now('UTC')->subDays(29)->startOfDay();

        $eventos30 = $seleccionado
            ? EventoSistema::where('dispositivo_id', $seleccionado->id)
                ->where('fecha_utc', '>=', $inicio)
                ->get()
            : collect();

        $tipos = [
            'power_on' => 'Cortes de luz',
            'brownout' => 'Caídas de tensión',
            'crash' => 'Cuelgues (panic)',
            'watchdog' => 'Cuelgues (watchdog)',
            'sw_reset' => 'Reinicios por software',
            'otro' => 'Otros',
        ];

        $labels = [];
        $claves = [];

        for ($i = 29; $i >= 0; $i--) {
            $dia = CarbonImmutable::now('UTC')->subDays($i);
            $clave = Fmt::local($dia, 'Y-m-d');
            $claves[$clave] = Fmt::local($dia, 'd/m');
        }

        $labels = array_values($claves);
        $seriesEventos = [];

        foreach (array_keys($tipos) as $tipo) {
            $seriesEventos[$tipo] = array_fill(0, count($labels), 0);
        }

        $totalesEventos = array_fill_keys(array_keys($tipos), 0);

        foreach ($eventos30 as $evento) {
            $clave = Fmt::local($evento->fecha_utc, 'Y-m-d');
            $indice = array_search($clave, array_keys($claves), true);

            if ($indice !== false) {
                $seriesEventos[$evento->tipo][$indice] += $evento->cantidad;
            }

            $totalesEventos[$evento->tipo] += $evento->cantidad;
        }

        $chartEventos = [
            'labels' => $labels,
            'series' => $seriesEventos,
            'nombres' => $tipos,
        ];

        return view('dashboard.salud', compact(
            'dispositivos',
            'seleccionado',
            'lectura',
            'eventos',
            'alertas',
            'chartEventos',
            'totalesEventos',
        ));
    }
}
