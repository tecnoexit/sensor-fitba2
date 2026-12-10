<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Dispositivo extends Model
{
    use HasFactory;

    protected $table = 'dispositivos';

    protected $fillable = [
        'device_id',
        'nombre',
        'ubicacion',
        'latitud',
        'longitud',
        'intervalo_sugerido_s',
        'offline_minutos',
        'umbral_temp_min',
        'umbral_temp_max',
        'umbral_hum_min',
        'umbral_hum_max',
        'firmware_version',
        'notas',
        'activo',
        'ultimo_contacto_utc',
        'ultima_lectura_utc',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'bool',
            'latitud' => 'float',
            'longitud' => 'float',
            'intervalo_sugerido_s' => 'integer',
            'offline_minutos' => 'integer',
            'umbral_temp_min' => 'float',
            'umbral_temp_max' => 'float',
            'umbral_hum_min' => 'float',
            'umbral_hum_max' => 'float',
            'ultimo_contacto_utc' => 'datetime',
            'ultima_lectura_utc' => 'datetime',
        ];
    }

    public function lecturas(): HasMany
    {
        return $this->hasMany(Lectura::class);
    }

    public function ultimaLectura(): HasOne
    {
        return $this->hasOne(Lectura::class)->latestOfMany('fecha_utc');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(EventoSistema::class);
    }

    public function alertas(): HasMany
    {
        return $this->hasMany(Alerta::class);
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public static function hashClave(string $clave): string
    {
        return hash('sha256', $clave);
    }

    /**
     * Genera y asigna una clave nueva. Devuelve la clave en claro (solo se
     * puede mostrar una vez; en la base queda únicamente el hash).
     */
    public function asignarClave(string $clave): void
    {
        $this->api_key_hash = self::hashClave($clave);
        $this->api_key_hint = substr($clave, -4);
    }

    public function claveApiValida(?string $clave): bool
    {
        if (! is_string($clave) || $clave === '' || ! $this->api_key_hash) {
            return false;
        }

        return hash_equals($this->api_key_hash, self::hashClave($clave));
    }

    public function estaEnLinea(): bool
    {
        if (! $this->activo || ! $this->ultima_lectura_utc) {
            return false;
        }

        $minutos = $this->offline_minutos ?: (int) config('sensor.offline_minutes_default', 30);

        return $this->ultima_lectura_utc->diffInMinutes(now('UTC'), true) <= $minutos;
    }

    public function estado(): string
    {
        if (! $this->activo) {
            return 'inactivo';
        }

        if (! $this->ultima_lectura_utc) {
            return 'sin_datos';
        }

        return $this->estaEnLinea() ? 'en_linea' : 'fuera_linea';
    }

    public function etiquetaEstado(): string
    {
        return match ($this->estado()) {
            'en_linea' => 'En línea',
            'fuera_linea' => 'Fuera de línea',
            'sin_datos' => 'Sin datos',
            default => 'Inactivo',
        };
    }
}
