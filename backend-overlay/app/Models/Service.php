<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes;

    protected $fillable = ['business_id', 'name', 'category', 'prefix', 'duration_minutes', 'max_daily_tickets', 'requires_appointment', 'is_active', 'description'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'requires_appointment' => 'boolean'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
