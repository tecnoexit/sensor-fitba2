<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\IngestaException;
use App\Http\Controllers\Controller;
use App\Services\IngestaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IngestaController extends Controller
{
    public function __invoke(Request $request, IngestaService $ingesta): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload)) {
            return response()->json([
                'ok' => false,
                'error' => 'JSON inválido.',
            ], 400);
        }

        $clave = $payload['api_key']
            ?? $request->header((string) config('sensor.api_key_header', 'X-API-Key'));

        try {
            $resultado = $ingesta->procesar($payload, is_string($clave) ? $clave : null);
        } catch (IngestaException $e) {
            return response()->json([
                'ok' => false,
                'error' => $e->getMessage(),
            ], $e->status);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'error' => 'Error interno al procesar la lectura.',
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'device_id' => $resultado['device_id'],
            'insertadas' => $resultado['insertadas'],
            'duplicadas' => $resultado['duplicadas'],
            'servidor_utc' => now('UTC')->toIso8601String(),
        ]);
    }
}
