@extends('layouts.app')
@use('App\Support\Fmt')

@section('title', 'Histórico')
@section('subtitle', 'Series de temperatura, humedad y luz')
@section('page', 'historico')

@section('content')
    <div class="card">
        <form method="GET" action="{{ route('historico') }}" class="filters">
            <div class="field">
                <label for="dispositivo">Dispositivo</label>
                <select name="dispositivo" id="dispositivo">
                    @foreach($dispositivos as $dispositivo)
                        <option value="{{ $dispositivo->id }}" @selected($seleccionado?->id === $dispositivo->id)>
                            {{ $dispositivo->nombre ?: $dispositivo->device_id }} ({{ $dispositivo->device_id }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="rango">Rango</label>
                <select name="rango" id="rango">
                    @foreach(['6h' => '6 horas', '24h' => '24 horas', '7d' => '7 días', '30d' => '30 días', '90d' => '90 días', '1a' => '1 año'] as $valor => $texto)
                        <option value="{{ $valor }}" @selected($rango === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn">Aplicar</button>
        </form>

        @if($seleccionado)
            <div class="flex gap-6 wrap mt-16">
                @foreach(['6h' => '6 h', '24h' => '24 h', '7d' => '7 días', '30d' => '30 días', '90d' => '90 días', '1a' => '1 año'] as $valor => $texto)
                    <a href="{{ route('historico', ['dispositivo' => $seleccionado->id, 'rango' => $valor]) }}"
                       class="btn btn-sm {{ $rango === $valor ? '' : 'btn-ghost' }}">{{ $texto }}</a>
                @endforeach
            </div>
        @endif
    </div>

    @if(! $seleccionado)
        <div class="card">
            <div class="empty">
                <span class="empty-icon">↗</span>
                <h3>No hay dispositivos</h3>
                <p>Creá una sonda para empezar a ver series históricas.</p>
                <a href="{{ route('dispositivos.create') }}" class="btn">Crear sonda</a>
            </div>
        </div>
    @elseif(! $datos || $datos['muestras'] === 0)
        <div class="card">
            <div class="empty">
                <span class="empty-icon">◷</span>
                <h3>Sin lecturas en el período</h3>
                <p>{{ $seleccionado->nombre ?: $seleccionado->device_id }} no tiene datos entre {{ Fmt::local($desde) }} y {{ Fmt::local($hasta) }}.</p>
                <a href="{{ route('historico', ['dispositivo' => $seleccionado->id, 'rango' => '30d']) }}" class="btn btn-ghost">Probar con 30 días</a>
            </div>
        </div>
    @else
        @php
            $intervalo = match (true) {
                $datos['bucket_s'] >= 86400 => '1 día',
                $datos['bucket_s'] >= 21600 => intdiv($datos['bucket_s'], 3600).' h',
                $datos['bucket_s'] >= 3600 => intdiv($datos['bucket_s'], 3600).' h',
                default => intdiv($datos['bucket_s'], 60).' min',
            };
        @endphp

        <div class="card mt-20">
            <div class="flex between wrap gap-10 ai-center">
                <div>
                    <h2>{{ $seleccionado->nombre ?: $seleccionado->device_id }}</h2>
                    <p class="muted small">
                        {{ Fmt::local($desde) }} — {{ Fmt::local($hasta) }}
                        · {{ $datos['muestras'] }} lecturas · agregadas cada {{ $intervalo }}
                    </p>
                </div>
                <span class="badge {{ $seleccionado->estaEnLinea() ? 'ok' : 'bad' }}">{{ $seleccionado->etiquetaEstado() }}</span>
            </div>
        </div>

        <div class="grid-2 mt-20">
            <section class="card">
                <header class="card-head">
                    <div>
                        <h2>Temperatura por estrato</h2>
                        <p>Promedio por intervalo (°C)</p>
                    </div>
                </header>
                <div class="chart-wrap"><canvas id="chartTemp"></canvas></div>
            </section>

            <section class="card">
                <header class="card-head">
                    <div>
                        <h2>Humedad por estrato</h2>
                        <p>Promedio por intervalo (% HR)</p>
                    </div>
                </header>
                <div class="chart-wrap"><canvas id="chartHum"></canvas></div>
            </section>
        </div>

        <section class="card">
            <header class="card-head">
                <div>
                    <h2>Luminosidad</h2>
                    <p>Promedio por intervalo (lux)</p>
                </div>
            </header>
            <div class="chart-wrap"><canvas id="chartLux"></canvas></div>
        </section>

        <section class="card">
            <header class="card-head">
                <div>
                    <h2>Resumen del período</h2>
                    <p>Mínimo, promedio, máximo y último valor de cada variable.</p>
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
                        @foreach(\App\Services\SeriesService::METRICAS as $clave => $meta)
                            @php($stats = $datos['stats'][$clave] ?? [])
                            <tr>
                                <td>{{ $meta['etiqueta'] }} <span class="muted small">({{ $meta['unidad'] }})</span></td>
                                <td class="num">{{ Fmt::numero($stats['min'] ?? null, $meta['grupo'] === 'lux' ? 0 : 1) }}</td>
                                <td class="num">{{ Fmt::numero($stats['avg'] ?? null, $meta['grupo'] === 'lux' ? 0 : 1) }}</td>
                                <td class="num">{{ Fmt::numero($stats['max'] ?? null, $meta['grupo'] === 'lux' ? 0 : 1) }}</td>
                                <td class="num strong">{{ Fmt::numero($stats['ultimo'] ?? null, $meta['grupo'] === 'lux' ? 0 : 1) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <script id="datos-historico" type="application/json">@json($datos)</script>

        @push('scripts')
            <script>
                (function () {
                    var datos = JSON.parse(document.getElementById('datos-historico').textContent);
                    if (!window.Chart) return;

                    var colores = { alto: '#e11d48', medio: '#f59e0b', bajo: '#0284c7' };
                    var nombres = { alto: 'Estrato alto', medio: 'Estrato medio', bajo: 'Estrato bajo' };

                    function lineas(id, prefijo, unidad) {
                        var canvas = document.getElementById(id);
                        if (!canvas) return;

                        new Chart(canvas, {
                            type: 'line',
                            data: {
                                labels: datos.labels,
                                datasets: ['alto', 'medio', 'bajo'].map(function (estrato) {
                                    return {
                                        label: nombres[estrato],
                                        data: datos.series[prefijo + '_' + estrato],
                                        borderColor: colores[estrato],
                                        backgroundColor: colores[estrato],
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
                                plugins: { legend: { position: 'bottom' } },
                                scales: {
                                    y: { ticks: { callback: function (v) { return v + ' ' + unidad; } } },
                                    x: { ticks: { maxTicksLimit: 8 } }
                                }
                            }
                        });
                    }

                    function lux(id) {
                        var canvas = document.getElementById(id);
                        if (!canvas) return;

                        new Chart(canvas, {
                            type: 'line',
                            data: {
                                labels: datos.labels,
                                datasets: [{
                                    label: 'Luminosidad',
                                    data: datos.series.luminosity,
                                    borderColor: '#0f766e',
                                    backgroundColor: 'rgba(15, 118, 110, .10)',
                                    borderWidth: 2,
                                    pointRadius: 0,
                                    tension: 0.35,
                                    fill: true,
                                    spanGaps: true
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    y: { beginAtZero: true, ticks: { callback: function (v) { return v + ' lux'; } } },
                                    x: { ticks: { maxTicksLimit: 10 } }
                                }
                            }
                        });
                    }

                    lineas('chartTemp', 'temp', '°C');
                    lineas('chartHum', 'hum', '%');
                    lux('chartLux');
                })();
            </script>
        @endpush
    @endif
@endsection
