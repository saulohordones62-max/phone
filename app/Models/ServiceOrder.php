<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ServiceOrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function financialEntries(): HasMany
    {
        return $this->hasMany(FinancialEntry::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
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
        static::saving(function (ServiceOrder $order): void {
            $order->total = max(0, (float) $order->labor_cost + (float) $order->parts_cost - (float) $order->discount);

            if ($order->isDirty('status') && $order->exists) {
                $allowedTransitions = [
                    'aguardando_avaliacao' => ['em_analise', 'cancelado'],
                    'em_analise' => ['aguardando_aprovacao', 'aguardando_peca', 'em_manutencao', 'cancelado'],
                    'aguardando_aprovacao' => ['em_manutencao', 'cancelado'],
                    'aguardando_peca' => ['em_manutencao', 'cancelado'],
                    'em_manutencao' => ['em_analise', 'em_teste', 'cancelado'],
                    'em_teste' => ['concluido', 'em_manutencao', 'cancelado'],
                    'concluido' => ['pronto_para_retirada', 'entregue', 'em_manutencao'],
                    'pronto_para_retirada' => ['entregue', 'em_manutencao'],
                    'entregue' => [],
                    'cancelado' => [],
                ];

                if (! in_array($order->status, $allowedTransitions[$order->getOriginal('status')] ?? [], true)) {
                    throw ValidationException::withMessages(['status' => 'Esta mudança de status não é permitida.']);
                }
            }

            if ($order->status === 'concluido') {
                $order->completed_at ??= now();
            }
            if ($order->status === 'entregue') {
                $order->delivered_at ??= now();
            }
        });

        static::created(function (ServiceOrder $order): void {
            if (! $order->public_number) {
                $year = $order->created_at?->format('Y') ?? now()->format('Y');
                $order->forceFill(['public_number' => 'OS-'.$year.'-'.str_pad((string) $order->getKey(), 6, '0', STR_PAD_LEFT)])->saveQuietly();
            }

            if (DB::getSchemaBuilder()->hasTable('service_order_status_histories')) {
                $order->statusHistories()->create([
                    'team_id' => $order->team_id,
                    'from_status' => null,
                    'to_status' => $order->status,
                    'user_id' => auth()->id(),
                    'comment' => request()->string('status_comment')->limit(2000)->toString() ?: 'Abertura da ordem.',
                ]);
            }
        });

        static::updated(function (ServiceOrder $order): void {
            if ($order->wasChanged('status') && DB::getSchemaBuilder()->hasTable('service_order_status_histories')) {
                $order->statusHistories()->create([
                    'team_id' => $order->team_id,
                    'from_status' => $order->getOriginal('status'),
                    'to_status' => $order->status,
                    'user_id' => auth()->id(),
                    'comment' => request()->string('status_comment')->limit(2000)->toString(),
                ]);
            }
        });
    }
}
