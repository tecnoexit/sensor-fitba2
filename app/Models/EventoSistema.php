<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventoSistema extends Model
{
    use HasFactory;

    protected $table = 'eventos_sistema';

    protected $fillable = [
        'dispositivo_id',
        'fecha_utc',
        'tipo',
        'cantidad',
        'reset_reason',
        'boot_count',
        'detalle',
    ];

    protected function casts(): array
    {
        return [
            'fecha_utc' => 'datetime',
            'cantidad' => 'integer',
            'boot_count' => 'integer',
        ];
    }

    public function dispositivo(): BelongsTo
    {
        return $this->belongsTo(Dispositivo::class);
    }

    public function etiquetaTipo(): string
    {
        return match ($this->tipo) {
            'power_on' => 'Corte de luz',
            'brownout' => 'Caída de tensión',
            'crash' => 'Cuelgue (panic)',
            'watchdog' => 'Cuelgue (watchdog)',
            'sw_reset' => 'Reinicio por software',
            default => 'Otro evento',
        };
    }
}
