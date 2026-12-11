@extends('layouts.app')
@use('App\Support\Fmt')

@section('title', 'Dispositivos')
@section('subtitle', 'Sondas registradas y sus claves de acceso')
@section('page', 'dispositivos')

@section('content')
    <section class="card">
        <header class="card-head">
            <div>
                <h2>Sondas registradas</h2>
                <p>{{ $dispositivos->count() }} en total.</p>
            </div>
            <a href="{{ route('dispositivos.create') }}" class="btn">Nueva sonda</a>
        </header>

        @if($dispositivos->isEmpty())
            <div class="empty">
                <span class="empty-icon">◎</span>
                <h3>Todavía no hay sondas</h3>
                <p>Creá la primera sonda, copiá su API key y configurala en el firmware.</p>
                <a href="{{ route('dispositivos.create') }}" class="btn">Crear sonda</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Dispositivo</th>
                            <th>Tipo</th>
                            <th>Estado</th>
                            <th>Ubicación</th>
                            <th>Última lectura</th>
                            <th class="num">Intervalo</th>
                            <th class="num">Offline</th>
                            <th class="num">Alertas</th>
                            <th>Firmware</th>
                            <th class="actions">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dispositivos as $dispositivo)
                            @php
                                $clase = match ($dispositivo->estado()) {
                                    'en_linea' => 'ok',
                                    'fuera_linea' => 'bad',
                                    'sin_datos' => 'warn',
                                    default => 'muted',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $dispositivo->nombre ?: $dispositivo->device_id }}</strong>
                                    <div class="muted tiny">{{ $dispositivo->device_id }}</div>
                                </td>
                                <td><span class="badge info">{{ $dispositivo->tipoEtiqueta() }}</span></td>
                                <td><span class="badge {{ $clase }}">{{ $dispositivo->etiquetaEstado() }}</span></td>
                                <td>{{ $dispositivo->ubicacion ?: '—' }}</td>
                                <td class="nowrap">
                                    {{ Fmt::local($dispositivo->ultima_lectura_utc) }}
                                    <div class="muted tiny">{{ Fmt::hace($dispositivo->ultima_lectura_utc) }}</div>
                                </td>
                                <td class="num">{{ $dispositivo->intervalo_sugerido_s }} s</td>
                                <td class="num">{{ $dispositivo->offline_minutos }} min</td>
                                <td class="num {{ $dispositivo->alertas_activas_count > 0 ? 'text-bad strong' : '' }}">{{ $dispositivo->alertas_activas_count }}</td>
                                <td>{{ $dispositivo->firmware_version ?: '—' }}</td>
                                <td class="actions">
                                    @if($dispositivo->esExterior())
                                        <a href="{{ route('exterior.index', ['dispositivo' => $dispositivo->id]) }}" class="btn btn-sm btn-ghost">Módulo</a>
                                    @endif
                                    <a href="{{ route('historico', ['dispositivo' => $dispositivo->id]) }}" class="btn btn-sm btn-ghost">Histórico</a>
                                    <a href="{{ route('dispositivos.edit', $dispositivo) }}" class="btn btn-sm btn-ghost">Editar</a>
                                    <form method="POST" action="{{ route('dispositivos.clave', $dispositivo) }}" class="inline-form" data-confirm="¿Generar una clave nueva? La sonda dejará de poder enviar datos hasta que actualices la clave en el firmware.">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-ghost">Nueva clave</button>
                                    </form>
                                    <form method="POST" action="{{ route('dispositivos.destroy', $dispositivo) }}" class="inline-form" data-confirm="¿Eliminar esta sonda?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
