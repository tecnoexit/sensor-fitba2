<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminTokenController extends Controller
{
    public function show(): View
    {
        return view('admin.entrar');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
        ]);

        $token = (string) config('sensor.admin_token');

        if ($token === '' || hash_equals($token, (string) $request->input('token'))) {
            $request->session()->put('admin_ok', true);

            return redirect()
                ->intended(route('dispositivos.index'))
                ->with('status', 'Acceso de administración habilitado.');
        }

        return back()->withErrors(['token' => 'Token incorrecto.']);
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('admin_ok');

        return back()->with('status', 'Sesión de administración cerrada.');
    }
}
