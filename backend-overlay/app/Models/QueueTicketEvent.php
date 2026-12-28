<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QueueTicketEvent extends Model
{
    protected $fillable = ['ticket_id', 'actor_id', 'from_status', 'to_status', 'meta'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }
}
