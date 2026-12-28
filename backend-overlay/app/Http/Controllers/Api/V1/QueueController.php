<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Branch;
use App\Models\QueueTicket;
use App\Models\Service;
use App\Services\QueueService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class QueueController extends Controller
{
    public function __construct(private QueueService $queues)
    {
    }

    public function index(Request $request)
    {
        $p = QueueTicket::where('customer_id', $request->user()->id)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')->paginate(min((int) $request->query('per_page', 20), 50));

        return ApiResponse::paginated($p, fn ($t) => $t->toApi());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
        ]);

        $ticket = $this->queues->issue($request->user(), Branch::findOrFail($data['branch_id']), Service::findOrFail($data['service_id']));

        return ApiResponse::ok($ticket->toApi(), 'Nomor antrian berhasil dibuat.', 201);
    }

    public function show(QueueTicket $ticket)
    {
        $ticket->load('branch');
        Gate::authorize('view', $ticket);

        return ApiResponse::ok($ticket->toApi());
    }

    public function cancel(Request $request, QueueTicket $ticket)
    {
        $ticket->load('branch');
        Gate::authorize('cancel', $ticket);
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:200']])['reason'] ?? null;

        return ApiResponse::ok($this->queues->cancel($request->user(), $ticket, $reason)->toApi(), 'Antrian dibatalkan.');
    }

    public function checkIn(Request $request, QueueTicket $ticket)
    {
        $code = $request->validate(['code' => ['required', 'string', 'max:10']])['code'];

        return ApiResponse::ok($this->queues->checkIn($request->user(), $ticket, $code)->toApi(), 'Check-in berhasil.');
    }

    public function tracking(QueueTicket $ticket)
    {
        $ticket->load(['branch.business', 'service']);
        Gate::authorize('view', $ticket);

        return ApiResponse::ok($this->queues->tracking($ticket));
    }
}
