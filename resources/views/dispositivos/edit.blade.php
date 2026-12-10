@extends('layouts.app')
@use('App\Support\Fmt')

@section('title', 'Editar sonda')
@section('subtitle', $dispositivo->device_id)
@section('page', 'dispositivos')

@section('content')
    <section class="card">
        <header class="card-head">
            <div>
                <h2>{{ $dispositivo->nombre ?: $dispositivo->device_id }}</h2>
                <p>
                    Estado: {{ $dispositivo->etiquetaEstado() }}
                    · última lectura {{ Fmt::local($dispositivo->ultima_lectura_utc) }}
                </p>
            </div>
            <a href="{{ route('historico', ['dispositivo' => $dispositivo->id]) }}" class="link">Ver histórico</a>
        </header>

        <form method="POST" action="{{ route('dispositivos.update', $dispositivo) }}">
            @csrf
            @method('PUT')
            @include('dispositivos._form')
        </form>
    </section>

    <section class="card">
        <header class="card-head">
            <div>
                <h2>Acciones</h2>
                <p>Operaciones destructivas o de seguridad.</p>
            </div>
        </header>

        <div class="flex gap-10 wrap">
            <form method="POST" action="{{ route('dispositivos.clave', $dispositivo) }}" data-confirm="¿Generar una clave nueva? La sonda dejará de enviar hasta actualizar el firmware.">
                @csrf
                <button type="submit" class="btn btn-ghost">Generar nueva API key</button>
            </form>

            <form method="POST" action="{{ route('dispositivos.destroy', $dispositivo) }}" data-confirm="¿Eliminar esta sonda? Solo es posible si no tiene lecturas.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Eliminar sonda</button>
            </form>
        </div>
    </section>
@endsection
