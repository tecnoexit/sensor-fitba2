<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Dispositivo;
use App\Models\LecturaExterior;
use App\Services\SeriesService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExteriorController extends Controller
{
    private const RANGOS = [
        '6h' => 6,
        '24h' => 24,
        '7d' => 168,
        '30d' => 720,
    ];

    public function index(Request $request, SeriesService $series): View
    {
        $dispositivos = Dispositivo::with('ultimaLecturaExterior')
            ->where('tipo', Dispositivo::TIPO_EXTERIOR)
            ->orderBy('device_id')
            ->get();

        $seleccionado = $dispositivos->firstWhere('id', (int) $request->query('dispositivo'))
            ?? $dispositivos->first();

        $rango = $this->rango($request);
        [$desde, $hasta] = $this->periodo($rango);

        $datos = $seleccionado
            ? $series->para($seleccionado, $desde, $hasta)
            : null;

        $lectura = $seleccionado?->ultimaLecturaExterior;
        $metricas = $seleccionado ? $series->metricasPara($seleccionado) : [];

        $ratio = $lectura?->ratioIr();

        return view('dashboard.exterior', compact(
            'dispositivos',
            'seleccionado',
            'rango',
            'datos',
            'lectura',
            'metricas',
            'ratio',
            'desde',
            'hasta',
        ));
    }

    /**
     * Exporta las lecturas crudas del período en CSV (una fila por lectura).
     */
    public function export(Request $request, Dispositivo $dispositivo): StreamedResponse
    {
        abort_unless($dispositivo->esExterior(), 404);

        $rango = $this->rango($request);
        [$desde, $hasta] = $this->periodo($rango);

        $archivo = sprintf(
            'exterior_%s_%s_%s.csv',
            $dispositivo->device_id,
            $desde->format('Ymd_His'),
            $hasta->format('Ymd_His'),
        );

        return response()->streamDownload(function () use ($dispositivo, $desde, $hasta) {
            $salida = fopen('php://output', 'w');

            // BOM para que Excel abra el archivo en UTF-8.
            fwrite($salida, "\xEF\xBB\xBF");

            fputcsv($salida, [
                'device_id',
                'fecha_utc',
                'temp_ambiente',
                'hum_ambiente',
                'luminosity',
                'infrared',
                'full_spectrum',
                'ratio_ir',
                'luz_saturado',
                'rssi',
            ]);

            LecturaExterior::query()
                ->where('dispositivo_id', $dispositivo->id)
                ->whereBetween('fecha_utc', [$desde, $hasta])
                ->orderBy('fecha_utc')
                ->chunk(1000, function ($filas) use ($salida, $dispositivo) {
                    foreach ($filas as $lectura) {
                        fputcsv($salida, [
                            $dispositivo->device_id,
                            $lectura->fecha_utc->format('Y-m-d H:i:s'),
                            $lectura->temp_ambiente,
                            $lectura->hum_ambiente,
                            $lectura->luminosity,
                            $lectura->infrared,
                            $lectura->full_spectrum,
                            $lectura->ratioIr(),
                            $lectura->luz_saturado === null ? '' : ($lectura->luz_saturado ? '1' : '0'),
                            $lectura->rssi,
                        ]);
                    }
                });

            fclose($salida);
        }, $archivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function rango(Request $request): string
    {
        $rango = (string) $request->query('rango', '24h');

        return array_key_exists($rango, self::RANGOS) ? $rango : '24h';
    }

    /**
     * @return array{0:CarbonImmutable,1:CarbonImmutable}
     */
    private function periodo(string $rango): array
    {
        $hasta = CarbonImmutable::now('UTC');
        $desde = $hasta->subHours(self::RANGOS[$rango]);

        return [$desde, $hasta];
    }
}
