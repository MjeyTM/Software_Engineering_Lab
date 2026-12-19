<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalOrder extends Model
{
    protected $fillable = [
        'encounter_id', 'doctor_id', 'service_id', 'type', 'name', 'status', 'urgent',
        'instructions', 'unit_price', 'quantity', 'sample_code', 'result', 'result_version',
        'completed_by', 'completed_at', 'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'type' => ServiceType::class,
            'status' => OrderStatus::class,
            'urgent' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function isPending(): bool
    {
        return in_array($this->status, [OrderStatus::Open, OrderStatus::Draft], true);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereIn('status', [OrderStatus::Open, OrderStatus::Draft]);
    }

    public function orderNumber(): string
    {
        return sprintf('ORD-%05d', $this->id);
    }

    public function queueLabel(): string
    {
        if ($this->status !== OrderStatus::Completed) {
            return $this->status->label();
        }

        return match ($this->type) {
            ServiceType::Lab => 'منتشرشده',
            ServiceType::Medication => 'تحویل‌شده',
            default => 'تکمیل‌شده',
        };
    }
}
