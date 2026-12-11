<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dispositivo;
use App\Services\SeriesService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SeriesController extends Controller
{
    private const RANGOS = [
        '6h' => 6,
        '24h' => 24,
        '7d' => 168,
        '30d' => 720,
        '90d' => 2160,
        '1a' => 8760,
    ];

    public function __invoke(Request $request, SeriesService $series): JsonResponse
    {
        $dispositivo = Dispositivo::query()
            ->when($request->query('dispositivo'), fn ($q, $id) => $q->whereKey($id))
            ->orderBy('device_id')
            ->first();

        if (! $dispositivo) {
            return response()->json(['ok' => false, 'error' => 'No hay dispositivos.'], 404);
        }

        $rango = (string) $request->query('rango', '24h');
        $horas = self::RANGOS[$rango] ?? self::RANGOS['24h'];

        $hasta = CarbonImmutable::now('UTC');
        $desde = $hasta->subHours($horas);

        return response()->json([
            'ok' => true,
            'dispositivo' => [
                'id' => $dispositivo->id,
                'device_id' => $dispositivo->device_id,
                'tipo' => $dispositivo->tipo,
                'tipo_etiqueta' => $dispositivo->tipoEtiqueta(),
                'nombre' => $dispositivo->nombre,
            ],
            'rango' => array_key_exists($rango, self::RANGOS) ? $rango : '24h',
            'datos' => $series->para($dispositivo, $desde, $hasta),
        ]);
    }
}
