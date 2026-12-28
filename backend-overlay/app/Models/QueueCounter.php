<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QueueCounter extends Model
{
    protected $fillable = ['branch_id', 'service_id', 'queue_date', 'last_number'];
}
