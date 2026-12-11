@php
    use App\Models\Alerta;

    try {
        $alertasActivas = Alerta::where('resuelta', false)->count();
    } catch (\Throwable $e) {
        $alertasActivas = 0;
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Resumen') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌱</text></svg>">
</head>
<body data-page="@yield('page')" data-live-url="{{ route('api.live') }}">
<div class="app-shell">
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-mark">◉</span>
            <div class="brand-text">
                <strong>Sonda</strong>
                <span>Agroclimática</span>
            </div>
        </div>

        <nav class="nav">
            <a href="{{ route('resumen') }}" class="nav-link {{ request()->routeIs('resumen') ? 'active' : '' }}">
                <span class="nav-icon">▦</span> Resumen
            </a>
            <a href="{{ route('exterior.index') }}" class="nav-link {{ request()->routeIs('exterior.*') ? 'active' : '' }}">
                <span class="nav-icon">☀</span> Exterior
            </a>
            <a href="{{ route('historico') }}" class="nav-link {{ request()->routeIs('historico') ? 'active' : '' }}">
                <span class="nav-icon">↗</span> Histórico
            </a>
            <a href="{{ route('salud') }}" class="nav-link {{ request()->routeIs('salud') ? 'active' : '' }}">
                <span class="nav-icon">✚</span> Salud
            </a>
            <a href="{{ route('alertas.index') }}" class="nav-link {{ request()->routeIs('alertas.*') ? 'active' : '' }}">
                <span class="nav-icon">!</span> Alertas
                @if($alertasActivas > 0)
                    <span class="nav-count">{{ $alertasActivas }}</span>
                @endif
            </a>
            <a href="{{ route('dispositivos.index') }}" class="nav-link {{ request()->routeIs('dispositivos.*') ? 'active' : '' }}">
                <span class="nav-icon">◎</span> Dispositivos
            </a>
        </nav>

        <div class="sidebar-foot">
            <div class="status-line">
                <span class="dot"></span>
                <span class="js-estado-global">Conectando…</span>
            </div>

            @if(config('sensor.admin_token'))
                @if(session('admin_ok'))
                    <form method="POST" action="{{ route('admin.salir') }}">
                        @csrf
                        <button type="submit" class="link-button">Cerrar modo admin</button>
                    </form>
                @else
                    <a href="{{ route('admin.entrar') }}" class="link">Modo administración</a>
                @endif
            @else
                <span class="tiny muted">Panel sin login</span>
            @endif

            <span class="tiny muted">{{ config('sensor.display_timezone') }}</span>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <div>
                <h1>@yield('title', 'Resumen')</h1>
                <p class="muted small">@yield('subtitle', 'Sonda agroclimática de tres estratos')</p>
            </div>
            <div class="topbar-right">
                <span class="pill">
                    <span class="dot"></span>
                    <span class="js-estado-global">en vivo</span>
                </span>
                <time id="reloj" class="clock">--:--:--</time>
            </div>
        </header>

        <main class="content">
            @if(session('status'))
                <div class="flash ok">{{ session('status') }}</div>
            @endif

            @if(session('error'))
                <div class="flash bad">{{ session('error') }}</div>
            @endif

            @if($errors->any())
                <div class="flash bad">
                    <strong>Revisá los datos:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(session('nueva_clave'))
                @php($nc = session('nueva_clave'))
                <div class="flash key">
                    <div>
                        <strong>API key de {{ $nc['device_id'] }}</strong>
                        <p>Copiala y cargala en la sonda. No se vuelve a mostrar.</p>
                    </div>
                    <div class="key-row">
                        <code id="clave-nueva">{{ $nc['clave'] }}</code>
                        <button type="button" class="btn btn-sm" data-copy="#clave-nueva">Copiar</button>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="footer">
            Datos guardados en UTC · mostrados en {{ config('sensor.display_timezone') }}
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
