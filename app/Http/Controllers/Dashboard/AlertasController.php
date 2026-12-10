<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Alerta;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AlertasController extends Controller
{
    public function index(): View
    {
        $activas = Alerta::with('dispositivo')
            ->where('resuelta', false)
            ->orderByRaw("CASE severidad WHEN 'critical' THEN 0 WHEN 'warning' THEN 1 ELSE 2 END")
            ->orderByDesc('fecha_utc')
            ->get();

        $resueltas = Alerta::with('dispositivo')
            ->where('resuelta', true)
            ->orderByDesc('resuelta_utc')
            ->limit(50)
            ->get();

        return view('dashboard.alertas', compact('activas', 'resueltas'));
    }

    public function resolver(Alerta $alerta): RedirectResponse
    {
        $alerta->update([
            'resuelta' => true,
            'resuelta_utc' => now('UTC'),
        ]);

        return back()->with('status', 'Alerta marcada como resuelta.');
    }

    public function resolverTodas(): RedirectResponse
    {
        $cantidad = Alerta::where('resuelta', false)->update([
            'resuelta' => true,
            'resuelta_utc' => now('UTC'),
        ]);

        return back()->with('status', "Se resolvieron {$cantidad} alertas.");
    }
}
