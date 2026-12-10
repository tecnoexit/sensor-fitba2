@extends('layouts.app')
@use('App\Support\Fmt')

@section('title', 'Alertas')
@section('subtitle', 'Problemas activos e historial de alertas')
@section('page', 'alertas')

@section('content')
    <section class="card">
        <header class="card-head">
            <div>
                <h2>Alertas activas</h2>
                <p>{{ $activas->count() }} sin resolver.</p>
            </div>

            @if($activas->isNotEmpty())
                <form method="POST" action="{{ route('alertas.resolverTodas') }}" data-confirm="¿Marcar todas las alertas como resueltas?">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm">Resolver todas</button>
                </form>
            @endif
        </header>

        @if($activas->isEmpty())
            <div class="empty">
                <span class="empty-icon">✓</span>
                <h3>Todo en orden</h3>
                <p>No hay alertas activas en este momento.</p>
            </div>
        @else
            <div class="alert-list">
                @foreach($activas as $alerta)
                    <div class="alert-item {{ $alerta->severidad }}">
                        <div style="flex:1">
                            <div class="flex between wrap gap-6 ai-center">
                                <h4>{{ $alerta->titulo }}</h4>
                                <div class="flex ai-center gap-6">
                                    <span class="badge {{ $alerta->severidad === 'critical' ? 'bad' : ($alerta->severidad === 'warning' ? 'warn' : 'info') }}">
                                        {{ $alerta->etiquetaSeveridad() }}
                                    </span>
                                    <form method="POST" action="{{ route('alertas.resolver', $alerta) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-ghost">Resolver</button>
                                    </form>
                                </div>
                            </div>
                            <p>{{ $alerta->mensaje }}</p>
                            <p class="tiny">
                                {{ $alerta->dispositivo?->nombre ?: $alerta->dispositivo?->device_id }}
                                <span class="muted">({{ $alerta->dispositivo?->device_id }})</span>
                                · {{ Fmt::local($alerta->fecha_utc) }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="card">
        <header class="card-head">
            <div>
                <h2>Alertas resueltas</h2>
                <p>Últimas 50 alertas cerradas.</p>
            </div>
        </header>

        @if($resueltas->isEmpty())
            <p class="muted small">Todavía no se resolvió ninguna alerta.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Alerta</th>
                            <th>Sonda</th>
                            <th>Severidad</th>
                            <th>Detectada</th>
                            <th>Resuelta</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($resueltas as $alerta)
                            <tr>
                                <td>
                                    <strong>{{ $alerta->titulo }}</strong>
                                    <div class="muted tiny">{{ $alerta->mensaje }}</div>
                                </td>
                                <td class="nowrap">{{ $alerta->dispositivo?->device_id }}</td>
                                <td>
                                    <span class="badge {{ $alerta->severidad === 'critical' ? 'bad' : ($alerta->severidad === 'warning' ? 'warn' : 'info') }}">
                                        {{ $alerta->etiquetaSeveridad() }}
                                    </span>
                                </td>
                                <td class="nowrap">{{ Fmt::local($alerta->fecha_utc) }}</td>
                                <td class="nowrap">{{ Fmt::local($alerta->resuelta_utc) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
