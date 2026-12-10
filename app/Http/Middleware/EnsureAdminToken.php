<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege las acciones de administración del panel cuando ADMIN_TOKEN
 * está configurado. Si el token está vacío, el panel queda abierto.
 */
class EnsureAdminToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) config('sensor.admin_token');

        if ($token === '' || $request->session()->get('admin_ok') === true) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['error' => 'No autorizado'], 403);
        }

        return redirect()->guest(route('admin.entrar'));
    }
}
