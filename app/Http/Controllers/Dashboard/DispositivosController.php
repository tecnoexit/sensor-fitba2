<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Dispositivo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DispositivosController extends Controller
{
    public function index(): View
    {
        $dispositivos = Dispositivo::with(['ultimaLectura', 'ultimaLecturaExterior'])
            ->withCount(['alertas as alertas_activas_count' => fn ($q) => $q->where('resuelta', false)])
            ->orderBy('device_id')
            ->get();

        return view('dispositivos.index', compact('dispositivos'));
    }

    public function create(): View
    {
        return view('dispositivos.create', [
            'dispositivo' => new Dispositivo([
                'tipo' => Dispositivo::TIPO_ESTRATOS,
                'intervalo_sugerido_s' => 60,
                'offline_minutos' => (int) config('sensor.offline_minutes_default', 5),
                'activo' => true,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate($this->reglas());

        $clave = $datos['api_key'] ?? null;
        unset($datos['api_key']);

        $datos['activo'] = $request->boolean('activo');
        $datos['tipo'] = $datos['tipo'] ?? Dispositivo::TIPO_ESTRATOS;
        $datos['intervalo_sugerido_s'] = $datos['intervalo_sugerido_s'] ?? 60;
        $datos['offline_minutos'] = $datos['offline_minutos'] ?? (int) config('sensor.offline_minutes_default', 5);

        $clave = $clave ?: Str::random(40);

        $dispositivo = new Dispositivo();
        $dispositivo->fill($datos);
        $dispositivo->asignarClave($clave);
        $dispositivo->save();

        return redirect()
            ->route('dispositivos.index')
            ->with('status', 'Dispositivo creado correctamente.')
            ->with('nueva_clave', [
                'device_id' => $dispositivo->device_id,
                'clave' => $clave,
            ]);
    }

    public function edit(Dispositivo $dispositivo): View
    {
        return view('dispositivos.edit', compact('dispositivo'));
    }

    public function update(Request $request, Dispositivo $dispositivo): RedirectResponse
    {
        $datos = $request->validate($this->reglas($dispositivo));

        $clave = $datos['api_key'] ?? null;
        unset($datos['api_key']);

        $datos['activo'] = $request->boolean('activo');
        $datos['tipo'] = $datos['tipo'] ?? Dispositivo::TIPO_ESTRATOS;
        $datos['intervalo_sugerido_s'] = $datos['intervalo_sugerido_s'] ?? 60;
        $datos['offline_minutos'] = $datos['offline_minutos'] ?? (int) config('sensor.offline_minutes_default', 5);

        if ($datos['tipo'] !== $dispositivo->tipo
            && ($dispositivo->lecturas()->exists() || $dispositivo->lecturasExterior()->exists())) {
            return back()
                ->withInput()
                ->with('error', 'No se puede cambiar el tipo de un dispositivo que ya tiene lecturas.');
        }

        $dispositivo->fill($datos);

        if ($clave) {
            $dispositivo->asignarClave($clave);
        }

        $dispositivo->save();

        $redireccion = redirect()
            ->route('dispositivos.index')
            ->with('status', 'Dispositivo actualizado.');

        if ($clave) {
            $redireccion->with('nueva_clave', [
                'device_id' => $dispositivo->device_id,
                'clave' => $clave,
            ]);
        }

        return $redireccion;
    }

    public function destroy(Dispositivo $dispositivo): RedirectResponse
    {
        if ($dispositivo->lecturas()->exists() || $dispositivo->lecturasExterior()->exists()) {
            return back()->with('error', 'No se puede eliminar un dispositivo con lecturas. Podés desactivarlo.');
        }

        $dispositivo->delete();

        return redirect()
            ->route('dispositivos.index')
            ->with('status', 'Dispositivo eliminado.');
    }

    public function regenerarClave(Dispositivo $dispositivo): RedirectResponse
    {
        $clave = Str::random(40);
        $dispositivo->asignarClave($clave);
        $dispositivo->save();

        return redirect()
            ->route('dispositivos.index')
            ->with('status', 'Se generó una nueva API key. Actualizala en la sonda.')
            ->with('nueva_clave', [
                'device_id' => $dispositivo->device_id,
                'clave' => $clave,
            ]);
    }

    private function reglas(?Dispositivo $dispositivo = null): array
    {
        return [
            'device_id' => [
                'required',
                'string',
                'max:64',
                'regex:/^[A-Za-z0-9._:-]+$/',
                Rule::unique('dispositivos', 'device_id')->ignore($dispositivo?->id),
            ],
            'nombre' => ['nullable', 'string', 'max:128'],
            'tipo' => ['nullable', 'string', Rule::in(array_keys(Dispositivo::TIPOS))],
            'ubicacion' => ['nullable', 'string', 'max:255'],
            'latitud' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180'],
            'intervalo_sugerido_s' => ['nullable', 'integer', 'min:10', 'max:86400'],
            'offline_minutos' => ['nullable', 'integer', 'min:1', 'max:10080'],
            'umbral_temp_min' => ['nullable', 'numeric', 'between:-40,125'],
            'umbral_temp_max' => ['nullable', 'numeric', 'between:-40,125'],
            'umbral_hum_min' => ['nullable', 'numeric', 'between:0,100'],
            'umbral_hum_max' => ['nullable', 'numeric', 'between:0,100'],
            'api_key' => ['nullable', 'string', 'min:8', 'max:128'],
            'notas' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
