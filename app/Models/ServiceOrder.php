<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceOrder extends Model
{
    protected $guarded = ['id'];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function device()
    {
        return $this->belongsTo(Device::class);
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
