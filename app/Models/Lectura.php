<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lectura extends Model
{
    use HasFactory;

    protected $table = 'lecturas';

    protected $fillable = [
        'dispositivo_id',
        'fecha_utc',
        'lectura_hash',
        'uptime_s',
        'boot_count',
        'temp_alto',
        'hum_alto',
        'temp_medio',
        'hum_medio',
        'temp_bajo',
        'hum_bajo',
        'luminosity',
        'infrared',
        'full_spectrum',
        'luz_saturado',
        'luz_ganancia',
        'luz_integracion_dms',
        'luz_escala',
        'firmware_version',
        'reset_reason',
        'free_heap',
        'min_free_heap',
        'rssi',
        'cnt_power_on',
        'cnt_brownout',
        'cnt_crash_panic',
        'cnt_wdt_reset',
        'cnt_sw_reset',
        'cnt_upload_ok',
        'cnt_upload_fail',
        'cnt_read_ok',
        'cnt_read_fail',
        'payload_json',
    ];

    protected function casts(): array
    {
        return [
            'fecha_utc' => 'datetime',
            'uptime_s' => 'integer',
            'boot_count' => 'integer',
            'temp_alto' => 'float',
            'hum_alto' => 'float',
            'temp_medio' => 'float',
            'hum_medio' => 'float',
            'temp_bajo' => 'float',
            'hum_bajo' => 'float',
            'luminosity' => 'integer',
            'infrared' => 'integer',
            'full_spectrum' => 'integer',
            'luz_saturado' => 'bool',
            'luz_ganancia' => 'integer',
            'luz_integracion_dms' => 'integer',
            'luz_escala' => 'float',
            'free_heap' => 'integer',
            'min_free_heap' => 'integer',
            'rssi' => 'integer',
            'cnt_power_on' => 'integer',
            'cnt_brownout' => 'integer',
            'cnt_crash_panic' => 'integer',
            'cnt_wdt_reset' => 'integer',
            'cnt_sw_reset' => 'integer',
            'cnt_upload_ok' => 'integer',
            'cnt_upload_fail' => 'integer',
            'cnt_read_ok' => 'integer',
            'cnt_read_fail' => 'integer',
            'payload_json' => 'array',
        ];
    }

    public function dispositivo(): BelongsTo
    {
        return $this->belongsTo(Dispositivo::class);
    }

    public function scopeEntre($query, $desde, $hasta)
    {
        return $query->whereBetween('fecha_utc', [$desde, $hasta]);
    }
}
