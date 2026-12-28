<?php

use App\Enums\RoleName;
use App\Models\Branch;
use App\Models\QueueTicket;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('queue.{ticketId}', function ($user, $ticketId) {
    $ticket = QueueTicket::with('branch')->find($ticketId);

    return $ticket !== null
        && ((int) $ticket->customer_id === (int) $user->id || $user->canOperateBranch($ticket->branch));
});

Broadcast::channel('branch.{branchId}.service.{serviceId}', function ($user, $branchId, $serviceId) {
    $branch = Branch::find($branchId);

    return $branch !== null && $user->canOperateBranch($branch);
});
