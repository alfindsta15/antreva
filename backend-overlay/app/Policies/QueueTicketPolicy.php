<?php

namespace App\Policies;

use App\Models\QueueTicket;
use App\Models\User;

class QueueTicketPolicy
{
    public function view(User $user, QueueTicket $ticket): bool
    {
        return (int) $ticket->customer_id === (int) $user->id || $user->canOperateBranch($ticket->branch);
    }

    public function cancel(User $user, QueueTicket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    public function operate(User $user, QueueTicket $ticket): bool
    {
        return $user->canOperateBranch($ticket->branch);
    }
}
