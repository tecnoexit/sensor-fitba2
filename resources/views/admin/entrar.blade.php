@extends('layouts.app')

@section('title', 'Modo administración')
@section('subtitle', 'Ingresá el token para habilitar las acciones de administración')
@section('page', 'admin')

@section('content')
    <section class="card" style="max-width:520px">
        <header class="card-head">
            <div>
                <h2>Token de administración</h2>
                <p>El token se configura en la variable de entorno <code>ADMIN_TOKEN</code>.</p>
            </div>
        </header>

        @if(! config('sensor.admin_token'))
            <div class="flash ok">
                El panel está abierto: no hay <code>ADMIN_TOKEN</code> configurado.
            </div>
            <a href="{{ route('dispositivos.index') }}" class="btn">Ir a dispositivos</a>
        @else
            <form method="POST" action="{{ route('admin.entrar.post') }}">
                @csrf
                <div class="field">
                    <label for="token">Token</label>
                    <input type="password" name="token" id="token" required autofocus>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn">Entrar</button>
                    <a href="{{ route('resumen') }}" class="btn btn-ghost">Volver</a>
                </div>
            </form>
        @endif
    </section>
@endsection
