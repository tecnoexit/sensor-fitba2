@extends('layouts.app')
@use('App\Support\Fmt')

@section('title', 'Resumen')
@section('subtitle', 'Estado actual de los equipos')
@section('page', 'resumen')

@section('content')
    <div class="stats-grid">
        <div class="stat">
            <span class="stat-label">Equipos</span>
            <strong class="stat-value js-live-total">{{ $resumen['dispositivos'] }}</strong>
            <span class="stat-foot">{{ $resumen['dispositivos'] }} registrados</span>
        </div>
        <div class="stat">
            <span class="stat-label">En línea</span>
            <strong class="stat-value">
                <span class="js-live-online">{{ $resumen['en_linea'] }}</span><span class="muted" style="font-size:1rem"> / {{ $resumen['dispositivos'] }}</span>
            </strong>
            <span class="stat-foot">según su último contacto</span>
        </div>
        <div class="stat">
            <span class="stat-label">Alertas activas</span>
            <strong class="stat-value js-live-alertas">{{ $resumen['alertas'] }}</strong>
            <span class="stat-foot"><a href="{{ route('alertas.index') }}">Ver alertas</a></span>
        </div>
        <div class="stat accent">
            <span class="stat-label">Última lectura</span>
            <strong class="stat-value js-live-ultima" style="font-size:1.45rem">{{ Fmt::hace($resumen['ultima']) }}</strong>
            <span class="stat-foot">{{ $resumen['ultima'] ? Fmt::local($resumen['ultima']) : 'sin lecturas' }}</span>
        </div>
    </div>

    @if($dispositivos->isEmpty())
        <div class="card">
            <div class="empty">
                <span class="empty-icon">◎</span>
                <h3>Todavía no hay sondas registradas</h3>
                <p>Creá la primera sonda, copiá su API key y configurala en el firmware.</p>
                <a href="{{ route('dispositivos.create') }}" class="btn">Crear sonda</a>
            </div>
        </div>
    @else
        <div class="grid-main">
            <section class="card">
                <header class="card-head">
                    <div>
                        <h2>Estado de los equipos</h2>
                        <p>Se actualiza automáticamente cada 20 segundos.</p>
                    </div>
                    <a href="{{ route('dispositivos.index') }}" class="link">Administrar</a>
                </header>

                <div class="devices">
                    @foreach($dispositivos as $dispositivo)
                        @php
                            $lectura = $dispositivo->lecturaReciente();
                            $esExterior = $dispositivo->esExterior();
                            $ratio = $esExterior ? $lectura?->ratioIr() : null;
                            $clase = match ($dispositivo->estado()) {
                                'en_linea' => 'ok',
                                'fuera_linea' => 'bad',
                                'sin_datos' => 'warn',
                                default => 'muted',
                            };
                        @endphp
                        <article class="device-card">
                            <header>
                                <div>
                                    <h3>{{ $dispositivo->nombre ?: $dispositivo->device_id }}</h3>
                                    <span class="device-meta">{{ $dispositivo->device_id }} · {{ $dispositivo->tipoEtiqueta() }}@if($dispositivo->ubicacion) · {{ $dispositivo->ubicacion }}@endif</span>
                                </div>
                                <span id="estado-{{ $dispositivo->id }}" class="badge {{ $clase }}">{{ $dispositivo->etiquetaEstado() }}</span>
                            </header>

                            @if($esExterior)
                                <div class="strata" style="grid-template-columns: 1fr;">
                                    <div class="stratum">
                                        <span class="stratum-name">Ambiente exterior</span>
                                        <span class="metric-value">
                                            <span id="temp-ambiente-{{ $dispositivo->id }}">{{ Fmt::numero($lectura?->temp_ambiente) }}</span><span class="metric-unit">°C</span>
                                        </span>
                                        <span class="metric-secondary">
                                            <span id="hum-ambiente-{{ $dispositivo->id }}">{{ Fmt::numero($lectura?->hum_ambiente) }}</span> <span class="metric-unit">% HR</span>
                                        </span>
                                    </div>
                                </div>
                            @else
                                <div class="strata">
                                    @foreach(['alto', 'medio', 'bajo'] as $estrato)
                                        <div class="stratum">
                                            <span class="stratum-name">{{ $estrato }}</span>
                                            <span class="metric-value">
                                                <span id="temp-{{ $estrato }}-{{ $dispositivo->id }}">{{ Fmt::numero($lectura?->{'temp_'.$estrato}) }}</span><span class="metric-unit">°C</span>
                                            </span>
                                            <span class="metric-secondary">
                                                <span id="hum-{{ $estrato }}-{{ $dispositivo->id }}">{{ Fmt::numero($lectura?->{'hum_'.$estrato}) }}</span> <span class="metric-unit">% HR</span>
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <dl class="mini-facts">
                                <div><dt>Lux</dt><dd id="lux-{{ $dispositivo->id }}">{{ Fmt::numero($lectura?->luminosity, 0) }}</dd></div>
                                @if($esExterior)
                                    <div><dt>Ratio IR</dt><dd id="ratio-{{ $dispositivo->id }}">{{ $ratio === null ? '—' : number_format($ratio, 3, ',', '.') }}</dd></div>
                                @endif
                                <div><dt>RSSI</dt><dd><span id="rssi-{{ $dispositivo->id }}">{{ $lectura?->rssi ?? '—' }}</span> dBm</dd></div>
                                <div><dt>Uptime</dt><dd>{{ Fmt::uptime($lectura?->uptime_s) }}</dd></div>
                                <div><dt>Firmware</dt><dd>{{ $lectura?->firmware_version ?: '—' }}</dd></div>
                                <div><dt>Última</dt><dd id="hace-{{ $dispositivo->id }}">{{ Fmt::hace($dispositivo->ultima_lectura_utc) }}</dd></div>
                                <div><dt>Alertas</dt><dd class="{{ $dispositivo->alertas_activas_count > 0 ? 'text-bad' : '' }}">{{ $dispositivo->alertas_activas_count }}</dd></div>
                            </dl>

                            <footer class="device-actions">
                                @if($esExterior)
                                    <a class="btn btn-sm btn-ghost" href="{{ route('exterior.index', ['dispositivo' => $dispositivo->id]) }}">Módulo exterior</a>
                                @endif
                                <a class="btn btn-sm btn-ghost" href="{{ route('historico', ['dispositivo' => $dispositivo->id]) }}">Histórico</a>
                                <a class="btn btn-sm btn-ghost" href="{{ route('salud', ['dispositivo' => $dispositivo->id]) }}">Salud</a>
                            </footer>
                        </article>
                    @endforeach
                </div>
            </section>

            <aside class="stack">
                <section class="card">
                    <header class="card-head">
                        <h2>Alertas activas</h2>
                        <a href="{{ route('alertas.index') }}" class="link">Ver todas</a>
                    </header>

                    @forelse($alertas as $alerta)
                        <div class="alert-item {{ $alerta->severidad }}">
                            <div>
                                <div class="flex between ai-center gap-6">
                                    <h4>{{ $alerta->titulo }}</h4>
                                    <span class="badge {{ $alerta->severidad === 'critical' ? 'bad' : ($alerta->severidad === 'warning' ? 'warn' : 'info') }}">{{ $alerta->etiquetaSeveridad() }}</span>
                                </div>
                                <p>{{ $alerta->mensaje }}</p>
                                <p class="tiny">{{ $alerta->dispositivo?->device_id }} · {{ Fmt::local($alerta->fecha_utc) }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="muted small">No hay alertas activas. 🎉</p>
                    @endforelse
                </section>

                <section class="card">
                    <header class="card-head">
                        <h2>Últimas lecturas</h2>
                    </header>

                    @if($ultimas->isEmpty())
                        <p class="muted small">Todavía no se recibieron lecturas.</p>
                    @else
                        <div class="table-wrap">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Sonda</th>
                                        <th>Hora</th>
                                        <th class="num">Temp.</th>
                                        <th class="num">Hum.</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($ultimas as $lectura)
                                        @php
                                            $esExtLectura = $lectura instanceof \App\Models\LecturaExterior;
                                            $tempLectura = $esExtLectura ? $lectura->temp_ambiente : $lectura->temp_alto;
                                            $humLectura = $esExtLectura ? $lectura->hum_ambiente : $lectura->hum_alto;
                                        @endphp
                                        <tr>
                                            <td>
                                                {{ $lectura->dispositivo?->device_id }}
                                                @if($esExtLectura)
                                                    <span class="badge info tiny">Exterior</span>
                                                @endif
                                            </td>
                                            <td class="nowrap">{{ Fmt::local($lectura->fecha_utc) }}</td>
                                            <td class="num">{{ Fmt::numero($tempLectura) }} °C</td>
                                            <td class="num">{{ Fmt::numero($humLectura) }} %</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </aside>
        </div>

        @if($principal && $datosSerie && $datosSerie['muestras'] > 0)
            @php
                $principalExterior = $principal->esExterior();

                $seriesResumen = $principalExterior
                    ? [['clave' => 'temp_ambiente', 'etiqueta' => 'Temperatura ambiente', 'color' => '#e11d48']]
                    : [
                        ['clave' => 'temp_alto', 'etiqueta' => 'Estrato alto', 'color' => '#e11d48'],
                        ['clave' => 'temp_medio', 'etiqueta' => 'Estrato medio', 'color' => '#f59e0b'],
                        ['clave' => 'temp_bajo', 'etiqueta' => 'Estrato bajo', 'color' => '#0284c7'],
                    ];
            @endphp

            <section class="card mt-20">
                <header class="card-head">
                    <div>
                        <h2>{{ $principalExterior ? 'Temperatura ambiente' : 'Temperatura' }} · últimas 24 h</h2>
                        <p>{{ $principal->nombre ?: $principal->device_id }} · {{ $datosSerie['muestras'] }} lecturas</p>
                    </div>
                    <a href="{{ route('historico', ['dispositivo' => $principal->id, 'rango' => '24h']) }}" class="link">Ampliar</a>
                </header>
                <div class="chart-wrap">
                    <canvas id="chartResumen"></canvas>
                </div>
            </section>

            <script id="datos-resumen" type="application/json">@json($datosSerie)</script>
            <script id="series-resumen" type="application/json">@json($seriesResumen)</script>

            @push('scripts')
                <script>
                    (function () {
                        var datos = JSON.parse(document.getElementById('datos-resumen').textContent);
                        var series = JSON.parse(document.getElementById('series-resumen').textContent);
                        var canvas = document.getElementById('chartResumen');
                        if (!window.Chart || !canvas) return;

                        new Chart(canvas, {
                            type: 'line',
                            data: {
                                labels: datos.labels,
                                datasets: series.map(function (serie) {
                                    return {
                                        label: serie.etiqueta,
                                        data: datos.series[serie.clave],
                                        borderColor: serie.color,
                                        backgroundColor: serie.color,
                                        borderWidth: 2,
                                        pointRadius: 0,
                                        tension: 0.35,
                                        spanGaps: true
                                    };
                                })
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: { mode: 'index', intersect: false },
                                plugins: { legend: { display: series.length > 1, position: 'bottom' } },
                                scales: {
                                    y: { ticks: { callback: function (v) { return v + ' °C'; } } },
                                    x: { ticks: { maxTicksLimit: 8 } }
                                }
                            }
                        });
                    })();
                </script>
            @endpush
        @endif
    @endif
@endsection
