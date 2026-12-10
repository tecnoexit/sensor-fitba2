@extends('layouts.app')
@use('App\Support\Fmt')

@section('title', 'Salud de la sonda')
@section('subtitle', 'Diagnóstico, estabilidad y eventos del sistema')
@section('page', 'salud')

@section('content')
    <div class="card">
        <form method="GET" action="{{ route('salud') }}" class="filters">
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
            <button type="submit" class="btn">Ver</button>
        </form>
    </div>

    @if(! $seleccionado)
        <div class="card">
            <div class="empty">
                <span class="empty-icon">✚</span>
                <h3>No hay dispositivos</h3>
                <p>Creá una sonda para ver su estado de salud.</p>
                <a href="{{ route('dispositivos.create') }}" class="btn">Crear sonda</a>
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
            $heapPct = ($lectura && $lectura->free_heap && $lectura->min_free_heap !== null && $lectura->free_heap > 0)
                ? null
                : null;
        @endphp

        <div class="card">
            <div class="flex between wrap gap-10 ai-center">
                <div>
                    <h2>{{ $seleccionado->nombre ?: $seleccionado->device_id }}</h2>
                    <p class="muted small">
                        {{ $seleccionado->device_id }}
                        @if($seleccionado->ubicacion) · {{ $seleccionado->ubicacion }}@endif
                        · último contacto {{ Fmt::hace($seleccionado->ultima_lectura_utc) }}
                    </p>
                </div>
                <span class="badge {{ $claseEstado }}">{{ $seleccionado->etiquetaEstado() }}</span>
            </div>

            @if($lectura)
                <div class="stats-inline mt-20">
                    <dl class="fact">
                        <dt>Firmware</dt>
                        <dd>{{ $lectura->firmware_version ?: '—' }}</dd>
                    </dl>
                    <dl class="fact">
                        <dt>Uptime</dt>
                        <dd>{{ Fmt::uptime($lectura->uptime_s) }}</dd>
                    </dl>
                    <dl class="fact">
                        <dt>Arranques</dt>
                        <dd>{{ $lectura->boot_count ?? '—' }}</dd>
                    </dl>
                    <dl class="fact">
                        <dt>Motivo del último reset</dt>
                        <dd style="font-size:.9rem">{{ $lectura->reset_reason ?: '—' }}</dd>
                    </dl>
                    <dl class="fact">
                        <dt>Heap libre</dt>
                        <dd>{{ $lectura->free_heap !== null ? number_format($lectura->free_heap / 1024, 1, ',', '.') . ' KB' : '—' }}</dd>
                    </dl>
                    <dl class="fact">
                        <dt>Heap mínimo</dt>
                        <dd>{{ $lectura->min_free_heap !== null ? number_format($lectura->min_free_heap / 1024, 1, ',', '.') . ' KB' : '—' }}</dd>
                    </dl>
                    <dl class="fact">
                        <dt>Señal WiFi</dt>
                        <dd class="{{ $lectura->rssi !== null && $lectura->rssi <= -85 ? 'text-bad' : '' }}">
                            {{ $lectura->rssi !== null ? $lectura->rssi . ' dBm' : '—' }}
                        </dd>
                    </dl>
                    <dl class="fact">
                        <dt>Lectura</dt>
                        <dd style="font-size:.9rem">{{ Fmt::local($lectura->fecha_utc) }}</dd>
                    </dl>
                </div>
            @else
                <p class="muted small mt-20">Esta sonda todavía no envió ninguna lectura.</p>
            @endif
        </div>

        @if($lectura)
            <div class="grid-2 mt-20">
                <section class="card">
                    <header class="card-head">
                        <div>
                            <h2>Contadores del firmware</h2>
                            <p>Valores acumulados desde el arranque del firmware.</p>
                        </div>
                    </header>
                    <div class="table-wrap">
                        <table class="table">
                            <tbody>
                                <tr><td>Cortes de luz (power_on)</td><td class="num">{{ $lectura->cnt_power_on ?? '—' }}</td></tr>
                                <tr><td>Caídas de tensión (brownout)</td><td class="num">{{ $lectura->cnt_brownout ?? '—' }}</td></tr>
                                <tr><td>Cuelgues (panic)</td><td class="num">{{ $lectura->cnt_crash_panic ?? '—' }}</td></tr>
                                <tr><td>Cuelgues (watchdog)</td><td class="num">{{ $lectura->cnt_wdt_reset ?? '—' }}</td></tr>
                                <tr><td>Reinicios por software</td><td class="num">{{ $lectura->cnt_sw_reset ?? '—' }}</td></tr>
                                <tr><td>Subidas correctas</td><td class="num">{{ $lectura->cnt_upload_ok ?? '—' }}</td></tr>
                                <tr><td>Subidas fallidas</td><td class="num">{{ $lectura->cnt_upload_fail ?? '—' }}</td></tr>
                                <tr><td>Lecturas correctas</td><td class="num">{{ $lectura->cnt_read_ok ?? '—' }}</td></tr>
                                <tr><td>Lecturas fallidas</td><td class="num">{{ $lectura->cnt_read_fail ?? '—' }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="card">
                    <header class="card-head">
                        <div>
                            <h2>Alertas activas</h2>
                            <p>Problemas detectados en esta sonda.</p>
                        </div>
                        <a href="{{ route('alertas.index') }}" class="link">Ver todas</a>
                    </header>

                    @forelse($alertas as $alerta)
                        <div class="alert-item {{ $alerta->severidad }} mt-8">
                            <div>
                                <div class="flex between ai-center gap-6">
                                    <h4>{{ $alerta->titulo }}</h4>
                                    <span class="badge {{ $alerta->severidad === 'critical' ? 'bad' : ($alerta->severidad === 'warning' ? 'warn' : 'info') }}">{{ $alerta->etiquetaSeveridad() }}</span>
                                </div>
                                <p>{{ $alerta->mensaje }}</p>
                                <p class="tiny">{{ Fmt::local($alerta->fecha_utc) }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="muted small">Sin alertas activas.</p>
                    @endforelse
                </section>
            </div>

            <section class="card">
                <header class="card-head">
                    <div>
                        <h2>Eventos del sistema · últimos 30 días</h2>
                        <p>Derivados de los contadores acumulativos del firmware.</p>
                    </div>
                </header>
                <div class="chart-wrap">
                    <canvas id="chartEventos"></canvas>
                </div>
            </section>

            <section class="card">
                <header class="card-head">
                    <div>
                        <h2>Últimos eventos</h2>
                        <p>Detalle de reinicios y fallos registrados.</p>
                    </div>
                </header>

                @if($eventos->isEmpty())
                    <p class="muted small">No hay eventos registrados.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tipo</th>
                                    <th class="num">Cantidad</th>
                                    <th>Motivo</th>
                                    <th>Arranques</th>
                                    <th>Detalle</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($eventos as $evento)
                                    <tr>
                                        <td class="nowrap">{{ Fmt::local($evento->fecha_utc) }}</td>
                                        <td>
                                            <span class="badge {{ $evento->tipo === 'power_on' || $evento->tipo === 'brownout' ? 'warn' : ($evento->tipo === 'crash' || $evento->tipo === 'watchdog' ? 'bad' : 'info') }}">
                                                {{ $evento->etiquetaTipo() }}
                                            </span>
                                        </td>
                                        <td class="num">{{ $evento->cantidad }}</td>
                                        <td>{{ $evento->reset_reason ?: '—' }}</td>
                                        <td class="num">{{ $evento->boot_count ?? '—' }}</td>
                                        <td class="muted small">{{ $evento->detalle ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <script id="datos-eventos" type="application/json">@json($chartEventos)</script>

            @push('scripts')
                <script>
                    (function () {
                        var canvas = document.getElementById('chartEventos');
                        var data = document.getElementById('datos-eventos');
                        if (!canvas || !data || !window.Chart) return;

                        var eventos = JSON.parse(data.textContent);
                        var colores = {
                            power_on: '#f59e0b',
                            brownout: '#f97316',
                            crash: '#dc2626',
                            watchdog: '#b91c1c',
                            sw_reset: '#2563eb',
                            otro: '#64748b'
                        };

                        var datasets = Object.keys(eventos.series).map(function (tipo) {
                            return {
                                label: eventos.nombres[tipo] || tipo,
                                data: eventos.series[tipo],
                                backgroundColor: colores[tipo] || '#94a3b8',
                                borderRadius: 3
                            };
                        });

                        new Chart(canvas, {
                            type: 'bar',
                            data: { labels: eventos.labels, datasets: datasets },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: { mode: 'index', intersect: false },
                                plugins: { legend: { position: 'bottom' } },
                                scales: {
                                    x: { stacked: true, ticks: { maxTicksLimit: 12 } },
                                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
                                }
                            }
                        });
                    })();
                </script>
            @endpush
        @endif
    @endif
@endsection
