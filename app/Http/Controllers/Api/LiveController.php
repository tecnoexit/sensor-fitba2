<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alerta;
use App\Models\Dispositivo;
use App\Support\Fmt;
use Illuminate\Http\JsonResponse;

class LiveController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $dispositivos = Dispositivo::with(['ultimaLectura', 'ultimaLecturaExterior'])
            ->orderBy('device_id')
            ->get();

        $alertas = Alerta::query()
            ->where('resuelta', false)
            ->selectRaw('dispositivo_id, COUNT(*) as total')
            ->groupBy('dispositivo_id')
            ->pluck('total', 'dispositivo_id');

        $ultima = $dispositivos->pluck('ultima_lectura_utc')->filter()->sortDesc()->first();

        return response()->json([
            'ok' => true,
            'servidor_utc' => now('UTC')->toIso8601String(),
            'resumen' => [
                'dispositivos' => $dispositivos->count(),
                'en_linea' => $dispositivos->filter(fn (Dispositivo $d) => $d->estaEnLinea())->count(),
                'alertas' => (int) $alertas->sum(),
                'ultima_lectura' => Fmt::iso($ultima),
                'ultima_lectura_hace' => $ultima ? Fmt::hace($ultima) : 'sin datos',
            ],
            'dispositivos' => $dispositivos->map(function (Dispositivo $d) use ($alertas) {
                $l = $d->lecturaReciente();

                $ratio = null;
                if ($d->esExterior() && $l) {
                    $ratio = $l->ratioIr();
                }

                return [
                    'id' => $d->id,
                    'device_id' => $d->device_id,
                    'tipo' => $d->tipo,
                    'tipo_etiqueta' => $d->tipoEtiqueta(),
                    'nombre' => $d->nombre,
                    'ubicacion' => $d->ubicacion,
                    'estado' => $d->estado(),
                    'estado_etiqueta' => $d->etiquetaEstado(),
                    'online' => $d->estaEnLinea(),
                    'ultima_lectura' => Fmt::iso($d->ultima_lectura_utc),
                    'ultima_lectura_hace' => Fmt::hace($d->ultima_lectura_utc),
                    'alertas_activas' => (int) ($alertas[$d->id] ?? 0),
                    'firmware' => $l?->firmware_version,
                    'uptime_s' => $l?->uptime_s,
                    'boot_count' => $l?->boot_count,
                    'rssi' => $l?->rssi,
                    'luminosity' => $l?->luminosity,
                    'infrared' => $l?->infrared,
                    'full_spectrum' => $l?->full_spectrum,
                    'ratio_ir' => $ratio,
                    'luz_saturado' => $l?->luz_saturado,
                    'ambiente' => [
                        'temp' => $l?->temp_ambiente,
                        'hum' => $l?->hum_ambiente,
                    ],
                    'temp' => [
                        'alto' => $l?->temp_alto,
                        'medio' => $l?->temp_medio,
                        'bajo' => $l?->temp_bajo,
                    ],
                    'hum' => [
                        'alto' => $l?->hum_alto,
                        'medio' => $l?->hum_medio,
                        'bajo' => $l?->hum_bajo,
                    ],
                ];
            })->values(),
        ]);
    }
}
