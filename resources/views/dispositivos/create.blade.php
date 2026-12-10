@extends('layouts.app')

@section('title', 'Nueva sonda')
@section('subtitle', 'Registrá un dispositivo y obtené su API key')
@section('page', 'dispositivos')

@section('content')
    <section class="card">
        <header class="card-head">
            <div>
                <h2>Datos de la sonda</h2>
                <p>El device_id y la API key deben coincidir con la configuración del firmware.</p>
            </div>
        </header>

        <form method="POST" action="{{ route('dispositivos.store') }}">
            @csrf
            @include('dispositivos._form')
        </form>
    </section>
@endsection
