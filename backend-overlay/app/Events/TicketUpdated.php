<?php

namespace App\Events;

use App\Models\QueueTicket;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TicketUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public QueueTicket $ticket)
    {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('queue.'.$this->ticket->id),
            new PrivateChannel("branch.{$this->ticket->branch_id}.service.{$this->ticket->service_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ticket.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'display_number' => $this->ticket->display_number,
            'status' => $this->ticket->status->value,
        ];
    }
}
