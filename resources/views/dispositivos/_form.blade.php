@php
    $esNuevo = ! $dispositivo->exists;
@endphp

<div class="form-grid">
    <div class="field">
        <label for="device_id">Identificador (device_id)</label>
        <input type="text" name="device_id" id="device_id" value="{{ old('device_id', $dispositivo->device_id) }}" maxlength="64" required>
        <span class="hint">Debe coincidir con el device_id configurado en el firmware. Solo letras, números, punto, guion, guion bajo o dos puntos.</span>
    </div>

    <div class="field">
        <label for="tipo">Tipo de equipo</label>
        <select name="tipo" id="tipo">
            @foreach(\App\Models\Dispositivo::TIPOS as $valor => $texto)
                <option value="{{ $valor }}" @selected(old('tipo', $dispositivo->tipo ?? \App\Models\Dispositivo::TIPO_ESTRATOS) === $valor)>{{ $texto }}</option>
            @endforeach
        </select>
        <span class="hint">Determina qué lecturas acepta y cómo se muestran en el panel.</span>
    </div>

    <div class="field">
        <label for="nombre">Nombre</label>
        <input type="text" name="nombre" id="nombre" value="{{ old('nombre', $dispositivo->nombre) }}" maxlength="128">
        <span class="hint">Nombre legible para el dashboard.</span>
    </div>

    <div class="field">
        <label for="ubicacion">Ubicación</label>
        <input type="text" name="ubicacion" id="ubicacion" value="{{ old('ubicacion', $dispositivo->ubicacion) }}" maxlength="255">
    </div>

    <div class="field">
        <label for="api_key">API key</label>
        <input type="text" name="api_key" id="api_key" value="{{ old('api_key') }}" maxlength="128" autocomplete="off">
        <span class="hint">{{ $esNuevo ? 'Si la dejás vacía se genera una clave aleatoria (se muestra una sola vez).' : 'Dejala vacía para conservar la clave actual.' }}</span>
    </div>

    <div class="field">
        <label for="latitud">Latitud</label>
        <input type="number" step="0.000001" name="latitud" id="latitud" value="{{ old('latitud', $dispositivo->latitud) }}" min="-90" max="90">
    </div>

    <div class="field">
        <label for="longitud">Longitud</label>
        <input type="number" step="0.000001" name="longitud" id="longitud" value="{{ old('longitud', $dispositivo->longitud) }}" min="-180" max="180">
    </div>

    <div class="field">
        <label for="intervalo_sugerido_s">Intervalo sugerido (segundos)</label>
        <input type="number" name="intervalo_sugerido_s" id="intervalo_sugerido_s" value="{{ old('intervalo_sugerido_s', $dispositivo->intervalo_sugerido_s ?? 60) }}" min="10" max="86400">
    </div>

    <div class="field">
        <label for="offline_minutos">Minutos para considerar fuera de línea</label>
        <input type="number" name="offline_minutos" id="offline_minutos" value="{{ old('offline_minutos', $dispositivo->offline_minutos ?? config('sensor.offline_minutes_default')) }}" min="1" max="10080">
    </div>

    <div class="field">
        <label for="umbral_temp_min">Umbral temperatura mínima (°C)</label>
        <input type="number" step="0.01" name="umbral_temp_min" id="umbral_temp_min" value="{{ old('umbral_temp_min', $dispositivo->umbral_temp_min) }}" min="-40" max="125">
        <span class="hint">Vacío = sin alerta por temperatura baja.</span>
    </div>

    <div class="field">
        <label for="umbral_temp_max">Umbral temperatura máxima (°C)</label>
        <input type="number" step="0.01" name="umbral_temp_max" id="umbral_temp_max" value="{{ old('umbral_temp_max', $dispositivo->umbral_temp_max) }}" min="-40" max="125">
    </div>

    <div class="field">
        <label for="umbral_hum_min">Umbral humedad mínima (%)</label>
        <input type="number" step="0.01" name="umbral_hum_min" id="umbral_hum_min" value="{{ old('umbral_hum_min', $dispositivo->umbral_hum_min) }}" min="0" max="100">
    </div>

    <div class="field">
        <label for="umbral_hum_max">Umbral humedad máxima (%)</label>
        <input type="number" step="0.01" name="umbral_hum_max" id="umbral_hum_max" value="{{ old('umbral_hum_max', $dispositivo->umbral_hum_max) }}" min="0" max="100">
    </div>

    <div class="field full">
        <label for="notas">Notas</label>
        <textarea name="notas" id="notas" maxlength="5000">{{ old('notas', $dispositivo->notas) }}</textarea>
    </div>

    <div class="check">
        <input type="hidden" name="activo" value="0">
        <input type="checkbox" name="activo" id="activo" value="1" @checked(old('activo', $dispositivo->activo ?? true))>
        <label for="activo">Dispositivo activo (acepta lecturas)</label>
    </div>
</div>

<div class="form-actions">
    <button type="submit" class="btn">{{ $esNuevo ? 'Crear sonda' : 'Guardar cambios' }}</button>
    <a href="{{ route('dispositivos.index') }}" class="btn btn-ghost">Cancelar</a>
</div>
