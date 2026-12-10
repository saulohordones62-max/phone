<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceOrder extends Model
{
    protected $guarded = ['id'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function getDeviceDisplayAttribute(): string
    {
        return trim(($this->device?->brand ?? '').' '.($this->device?->model ?? '')) ?: '—';
    }

    public function getTotalDisplayAttribute(): string
    {
        return 'R$ '.number_format((float) $this->total, 2, ',', '.');
    }

    public function getCreatedAtDisplayAttribute(): string
    {
        return $this->created_at?->format('d/m/Y H:i') ?? '—';
    }

    protected static function booted(): void
    {
        static::saving(function ($o) {
            $o->total = max(0, $o->labor_cost + $o->parts_cost - $o->discount);
            if ($o->status === 'concluido') {
                $o->completed_at ??= now();
            }
            if ($o->status === 'entregue') {
                $o->delivered_at ??= now();
            }
        });
    }
}
