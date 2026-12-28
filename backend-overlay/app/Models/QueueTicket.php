<?php

namespace App\Models;

use App\Enums\QueueStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueueTicket extends Model
{
    protected $fillable = [
        'branch_id', 'service_id', 'customer_id', 'queue_date', 'sequence_number', 'display_number',
        'status', 'source', 'appointment_id', 'called_at', 'serving_at', 'completed_at', 'served_by',
        'skip_reason', 'cancel_reason', 'recall_count', 'arrived_at', 'passed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => QueueStatus::class,
            'called_at' => 'datetime',
            'serving_at' => 'datetime',
            'completed_at' => 'datetime',
            'arrived_at' => 'datetime',
            'passed_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'display_number' => $this->display_number,
            'sequence_number' => $this->sequence_number,
            'status' => $this->status->value,
            'queue_date' => $this->queue_date,
            'branch_id' => $this->branch_id,
            'service_id' => $this->service_id,
            'called_at' => $this->called_at?->toIso8601String(),
            'serving_at' => $this->serving_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'skip_reason' => $this->skip_reason,
            'cancel_reason' => $this->cancel_reason,
            'recall_count' => $this->recall_count,
            'arrived' => $this->arrived_at !== null,
            'arrived_at' => $this->arrived_at?->toIso8601String(),
            'passed_at' => $this->passed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
