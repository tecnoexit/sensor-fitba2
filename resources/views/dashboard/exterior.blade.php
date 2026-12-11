@extends('layouts.app')
@use('App\Support\Fmt')

@section('title', 'Estación exterior')
@section('subtitle', 'Ambiente exterior, luz y energía radiante')
@section('page', 'exterior')

@section('content')
    <div class="card">
        <form method="GET" action="{{ route('exterior.index') }}" class="filters">
            <div class="field">
                <label for="dispositivo">Estación</label>
                <select name="dispositivo" id="dispositivo">
                    @forelse($dispositivos as $dispositivo)
                        <option value="{{ $dispositivo->id }}" @selected($seleccionado?->id === $dispositivo->id)>
                            {{ $dispositivo->nombre ?: $dispositivo->device_id }} ({{ $dispositivo->device_id }})
                        </option>
                    @empty
                        <option value="">Sin estaciones exteriores</option>
                    @endforelse
                </select>
            </div>
            <div class="field">
                <label for="rango">Rango</label>
                <select name="rango" id="rango">
                    @foreach(['6h' => '6 horas', '24h' => '24 horas', '7d' => '7 días', '30d' => '30 días'] as $valor => $texto)
                        <option value="{{ $valor }}" @selected($rango === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn">Aplicar</button>
        </form>

        @if($seleccionado)
            <div class="flex gap-6 wrap mt-16">
                @foreach(['6h' => '6 h', '24h' => '24 h', '7d' => '7 días', '30d' => '30 días'] as $valor => $texto)
                    <a href="{{ route('exterior.index', ['dispositivo' => $seleccionado->id, 'rango' => $valor]) }}"
                       class="btn btn-sm {{ $rango === $valor ? '' : 'btn-ghost' }}">{{ $texto }}</a>
                @endforeach
            </div>
        @endif
    </div>

    @if($dispositivos->isEmpty())
        <div class="card">
            <div class="empty">
                <span class="empty-icon">☀</span>
                <h3>No hay estaciones exteriores</h3>
                <p>Creá un dispositivo con tipo <strong>Estación exterior</strong> para ver su ambiente y su luz.</p>
                <a href="{{ route('dispositivos.create') }}" class="btn">Crear estación</a>
            </div>
        </div>
    @elseif(! $datos || $datos['muestras'] === 0)
        <div class="card">
            <div class="empty">
                <span class="empty-icon">◷</span>
                <h3>Sin lecturas en el período</h3>
                <p>{{ $seleccionado->nombre ?: $seleccionado->device_id }} no tiene datos entre {{ Fmt::local($desde) }} y {{ Fmt::local($hasta) }}.</p>
                <a href="{{ route('exterior.index', ['dispositivo' => $seleccionado->id, 'rango' => '30d']) }}" class="btn btn-ghost">Probar con 30 días</a>
            </div>
        </div>
    @else
        @php
            $estado = $seleccionado->estado();
            $claseEstado = match ($estado) {
                'en_linea' => 'ok',
                'fuera_linea' => 'bad',
                'sin_datos' => 'warn',
                default => 'muted',
            };

            $luzApagada = $lectura
                && (int) $lectura->luminosity === 0
                && (int) $lectura->infrared === 0
                && (int) $lectura->full_spectrum === 0;

            $etiquetaRatio = match (true) {
                $luzApagada => 'Sin luz (noche o fallo del sensor)',
                $ratio === null => 'Sin datos de luz',
                $ratio >= 0.30 => 'Sol directo · mayor carga radiante',
                $ratio <= 0.25 => 'Luz difusa · menor carga radiante',
                default => 'Transición entre difusa y directa',
            };

            $claseRatio = $luzApagada ? 'muted' : ($ratio === null ? 'muted' : ($ratio >= 0.30 ? 'warn' : 'ok'));
        @endphp

        <div class="card mt-20">
            <div class="flex between wrap gap-10 ai-center">
                <div>
                    <h2>{{ $seleccionado->nombre ?: $seleccionado->device_id }}</h2>
                    <p class="muted small">
                        {{ $seleccionado->device_id }}
                        @if($seleccionado->ubicacion) · {{ $seleccionado->ubicacion }} @endif
                        · última lectura {{ Fmt::hace($seleccionado->ultima_lectura_utc) }}
                    </p>
                </div>
                <div class="flex gap-6 ai-center wrap">
                    <a href="{{ route('exterior.export', ['dispositivo' => $seleccionado->id, 'rango' => $rango]) }}"
                       class="btn btn-sm btn-ghost">Exportar CSV</a>
                    <span class="badge {{ $claseEstado }}">{{ $seleccionado->etiquetaEstado() }}</span>
                </div>
            </div>

            <div class="stats-grid mt-20">
                <div class="stat">
                    <span class="stat-label">Temperatura ambiente</span>
                    <strong class="stat-value">{{ Fmt::numero($lectura?->temp_ambiente, 1) }}<span class="muted" style="font-size:1rem"> °C</span></strong>
                    <span class="stat-foot">SHT3X exterior</span>
                </div>
                <div class="stat">
                    <span class="stat-label">Humedad ambiente</span>
                    <strong class="stat-value">{{ Fmt::numero($lectura?->hum_ambiente, 1) }}<span class="muted" style="font-size:1rem"> %</span></strong>
                    <span class="stat-foot">Humedad relativa</span>
                </div>
                <div class="stat">
                    <span class="stat-label">Luminosidad</span>
                    <strong class="stat-value">{{ Fmt::numero($lectura?->luminosity, 0) }}<span class="muted" style="font-size:1rem"> lux</span></strong>
                    <span class="stat-foot">{{ $lectura?->luz_saturado ? 'Sensor saturado: lux poco confiable' : 'TSL2561 · canal calculado' }}</span>
                </div>
                <div class="stat accent">
                    <span class="stat-label">Ratio IR / total</span>
                    <strong class="stat-value">{{ $ratio === null ? '—' : number_format($ratio, 3, ',', '.') }}</strong>
                    <span class="stat-foot">{{ $etiquetaRatio }}</span>
                </div>
            </div>

            <dl class="mini-facts" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
                <div><dt>Estado de luz</dt><dd><span class="badge {{ $claseRatio }}">{{ $ratio === null ? 'Sin datos' : ($ratio >= 0.30 ? 'Directa' : ($ratio <= 0.25 ? 'Difusa' : 'Mixta')) }}</span></dd></div>
                <div><dt>Señal WiFi</dt><dd class="{{ $lectura && $lectura->rssi !== null && $lectura->rssi <= -85 ? 'text-bad' : '' }}">{{ $lectura?->rssi !== null ? $lectura->rssi.' dBm' : '—' }}</dd></div>
                <div><dt>Firmware</dt><dd>{{ $lectura?->firmware_version ?: '—' }}</dd></div>
                <div><dt>Uptime</dt><dd>{{ Fmt::uptime($lectura?->uptime_s) }}</dd></div>
                <div><dt>IR crudo (CH1)</dt><dd>{{ $lectura?->infrared !== null ? number_format($lectura->infrared, 0, ',', '.') : '—' }}</dd></div>
                <div><dt>Full spectrum (CH0)</dt><dd>{{ $lectura?->full_spectrum !== null ? number_format($lectura->full_spectrum, 0, ',', '.') : '—' }}</dd></div>
                <div><dt>Ganancia / integración</dt><dd>{{ $lectura?->luz_ganancia ?? '—' }}× / {{ $lectura?->luz_integracion_dms !== null ? $lectura->luz_integracion_dms.' dms' : '—' }}</dd></div>
                <div><dt>Promedio período</dt><dd>{{ Fmt::numero($datos['stats']['temp_ambiente']['avg'] ?? null, 1) }} °C · {{ Fmt::numero($datos['stats']['hum_ambiente']['avg'] ?? null, 1) }} %</dd></div>
            </dl>
        </div>

        <div class="grid-2 mt-20">
            <section class="card">
                <header class="card-head">
                    <div>
                        <h2>Temperatura ambiente</h2>
                        <p>Promedio por intervalo (°C)</p>
                    </div>
                </header>
                <div class="chart-wrap"><canvas id="chartExtTemp"></canvas></div>
            </section>

            <section class="card">
                <header class="card-head">
                    <div>
                        <h2>Humedad ambiente</h2>
                        <p>Promedio por intervalo (% HR)</p>
                    </div>
                </header>
                <div class="chart-wrap"><canvas id="chartExtHum"></canvas></div>
            </section>
        </div>

        <div class="grid-2 mt-20">
            <section class="card">
                <header class="card-head">
                    <div>
                        <h2>Luminosidad</h2>
                        <p>Escala logarítmica · promedio por intervalo (lux)</p>
                    </div>
                </header>
                <div class="chart-wrap"><canvas id="chartExtLux"></canvas></div>
            </section>

            <section class="card">
                <header class="card-head">
                    <div>
                        <h2>Energía recibida por las plantas</h2>
                        <p>Ratio IR / total (CH1 / CH0) · 0,25 difusa · 0,30+ directa</p>
                    </div>
                </header>
                <div class="chart-wrap"><canvas id="chartExtRatio"></canvas></div>
            </section>
        </div>

        <section class="card">
            <header class="card-head">
                <div>
                    <h2>Resumen del período</h2>
                    <p>Mínimo, promedio, máximo y último valor.</p>
                </div>
            </header>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Variable</th>
                            <th class="num">Mínimo</th>
                            <th class="num">Promedio</th>
                            <th class="num">Máximo</th>
                            <th class="num">Último</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($metricas as $clave => $meta)
                            @php
                                $stats = $datos['stats'][$clave] ?? [];
                                $decimales = $meta['decimales'] ?? 2;
                            @endphp
                            <tr>
                                <td>{{ $meta['etiqueta'] }} @if($meta['unidad'] !== '')<span class="muted small">({{ $meta['unidad'] }})</span>@endif</td>
                                <td class="num">{{ Fmt::numero($stats['min'] ?? null, $decimales) }}</td>
                                <td class="num">{{ Fmt::numero($stats['avg'] ?? null, $decimales) }}</td>
                                <td class="num">{{ Fmt::numero($stats['max'] ?? null, $decimales) }}</td>
                                <td class="num strong">{{ Fmt::numero($stats['ultimo'] ?? null, $decimales) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="muted small mt-16">
                <strong>IR</strong> y <strong>full spectrum</strong> son cuentas crudas del TSL2561, no lux.
                El ratio es un indicador cualitativo de luz difusa vs. sol directo; no es una medida calibrada de W/m².
            </p>
        </section>

        <script id="datos-exterior" type="application/json">@json($datos)</script>

        @push('scripts')
            <script>
                (function () {
                    var datos = JSON.parse(document.getElementById('datos-exterior').textContent);
                    if (!window.Chart) return;

                    function linea(id, valores, etiqueta, color, opciones) {
                        var canvas = document.getElementById(id);
                        if (!canvas) return;

                        new Chart(canvas, {
                            type: 'line',
                            data: {
                                labels: datos.labels,
                                datasets: [{
                                    label: etiqueta,
                                    data: valores,
                                    borderColor: color,
                                    backgroundColor: color,
                                    borderWidth: 2,
                                    pointRadius: 0,
                                    tension: 0.35,
                                    spanGaps: true
                                }]
                            },
                            options: Object.assign({
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: { mode: 'index', intersect: false },
                                plugins: { legend: { display: false } },
                                scales: { x: { ticks: { maxTicksLimit: 10 } } }
                            }, opciones || {})
                        });
                    }

                    linea('chartExtTemp', datos.series.temp_ambiente, 'Temperatura ambiente', '#e11d48', {
                        scales: {
                            y: { ticks: { callback: function (v) { return v + ' °C'; } } },
                            x: { ticks: { maxTicksLimit: 8 } }
                        }
                    });

                    linea('chartExtHum', datos.series.hum_ambiente, 'Humedad ambiente', '#0284c7', {
                        scales: {
                            y: { beginAtZero: false, ticks: { callback: function (v) { return v + ' %'; } } },
                            x: { ticks: { maxTicksLimit: 8 } }
                        }
                    });

                    linea('chartExtLux', datos.series.luminosity.map(function (v) {
                        return v !== null && v > 0 ? v : null;
                    }), 'Luminosidad', '#0f766e', {
                        scales: {
                            y: {
                                type: 'logarithmic',
                                min: 1,
                                ticks: { callback: function (v) { return v + ' lux'; } }
                            },
                            x: { ticks: { maxTicksLimit: 10 } }
                        }
                    });

                    linea('chartExtRatio', datos.series.ratio_ir, 'Ratio IR / total', '#b45309', {
                        scales: {
                            y: {
                                min: 0,
                                max: 1,
                                ticks: {
                                    stepSize: 0.1,
                                    callback: function (v) { return Number(v).toFixed(1).replace('.', ','); }
                                }
                            },
                            x: { ticks: { maxTicksLimit: 10 } }
                        }
                    });
                })();
            </script>
        @endpush
    @endif
@endsection
