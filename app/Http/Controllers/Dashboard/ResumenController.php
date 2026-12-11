<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Alerta;
use App\Models\Dispositivo;
use App\Models\Lectura;
use App\Models\LecturaExterior;
use App\Services\SeriesService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class ResumenController extends Controller
{
    public function index(SeriesService $series): View
    {
        $dispositivos = Dispositivo::with(['ultimaLectura', 'ultimaLecturaExterior'])
            ->withCount(['alertas as alertas_activas_count' => fn ($q) => $q->where('resuelta', false)])
            ->orderBy('device_id')
            ->get();

        $principal = $dispositivos
            ->sortByDesc(fn (Dispositivo $d) => $d->ultima_lectura_utc?->getTimestamp() ?? 0)
            ->first();

        $datosSerie = null;
        $metricas = [];

        if ($principal) {
            $hasta = CarbonImmutable::now('UTC');
            $datosSerie = $series->para($principal, $hasta->subDay(), $hasta);
            $metricas = $series->metricasPara($principal);
        }

        $alertas = Alerta::with('dispositivo')
            ->where('resuelta', false)
            ->orderByDesc('fecha_utc')
            ->limit(6)
            ->get();

        $ultimas = Lectura::with('dispositivo')
            ->orderByDesc('fecha_utc')
            ->limit(8)
            ->get()
            ->concat(
                LecturaExterior::with('dispositivo')
                    ->orderByDesc('fecha_utc')
                    ->limit(8)
                    ->get()
            )
            ->sortByDesc(fn ($lectura) => $lectura->fecha_utc?->getTimestamp() ?? 0)
            ->take(8)
            ->values();

        $ultima = $dispositivos->pluck('ultima_lectura_utc')->filter()->sortDesc()->first();

        $resumen = [
            'dispositivos' => $dispositivos->count(),
            'en_linea' => $dispositivos->filter(fn (Dispositivo $d) => $d->estaEnLinea())->count(),
            'alertas' => Alerta::where('resuelta', false)->count(),
            'ultima' => $ultima,
        ];

        return view('dashboard.resumen', compact(
            'dispositivos',
            'principal',
            'datosSerie',
            'metricas',
            'alertas',
            'ultimas',
            'resumen',
        ));
    }
}
