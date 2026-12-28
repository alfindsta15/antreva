<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use SoftDeletes;

    protected $fillable = ['business_id', 'name', 'address', 'lat', 'lng', 'timezone', 'phone', 'status', 'operating_hours'];

    protected function casts(): array
    {
        return ['operating_hours' => 'array'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'branch_service')->withPivot(['is_active', 'daily_limit']);
    }
}
