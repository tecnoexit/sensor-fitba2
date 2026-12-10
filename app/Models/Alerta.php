<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alerta extends Model
{
    use HasFactory;

    protected $table = 'alertas';

    protected $fillable = [
        'dispositivo_id',
        'tipo',
        'severidad',
        'titulo',
        'mensaje',
        'valor',
        'umbral',
        'fecha_utc',
        'resuelta',
        'resuelta_utc',
    ];

    protected function casts(): array
    {
        return [
            'fecha_utc' => 'datetime',
            'resuelta_utc' => 'datetime',
            'resuelta' => 'bool',
            'valor' => 'float',
            'umbral' => 'float',
        ];
    }

    public function dispositivo(): BelongsTo
    {
        return $this->belongsTo(Dispositivo::class);
    }

    public function scopeActivas($query)
    {
        return $query->where('resuelta', false);
    }

    public function etiquetaSeveridad(): string
    {
        return match ($this->severidad) {
            'critical' => 'Crítica',
            'warning' => 'Advertencia',
            default => 'Info',
        };
    }
}
