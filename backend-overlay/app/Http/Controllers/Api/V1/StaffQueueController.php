<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\QueueStatus;
use App\Exceptions\ApiException;
use App\Models\Branch;
use App\Models\QueueTicket;
use App\Models\Service;
use App\Services\CheckInCode;
use App\Services\QueueService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class StaffQueueController extends Controller
{
    public function __construct(private QueueService $queues)
    {
    }

    public function index(Request $request)
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
        ]);
        $branch = Branch::findOrFail($data['branch_id']);
        $this->authorizeBranch($request, $branch);

        $tickets = QueueTicket::where('branch_id', $branch->id)
            ->where('queue_date', now($branch->timezone)->toDateString())
            ->whereIn('status', QueueStatus::active())
            ->when($data['service_id'] ?? null, fn ($q, $s) => $q->where('service_id', $s))
            ->orderBy('sequence_number')->get();

        return ApiResponse::ok($tickets->map->toApi()->values());
    }

    public function next(Request $request)
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
        ]);
        $ticket = $this->queues->callNext($request->user(), Branch::findOrFail($data['branch_id']), Service::findOrFail($data['service_id']));

        return ApiResponse::ok($ticket->toApi(), 'Antrian dipanggil.');
    }

    public function recall(Request $request, QueueTicket $ticket)
    {
        return ApiResponse::ok($this->queues->recall($request->user(), $ticket)->toApi(), 'Antrian dipanggil ulang.');
    }

    public function skip(Request $request, QueueTicket $ticket)
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:200']])['reason'];

        return ApiResponse::ok($this->queues->skip($request->user(), $ticket, $reason)->toApi(), 'Antrian dilewati.');
    }

    public function start(Request $request, QueueTicket $ticket)
    {
        return ApiResponse::ok($this->queues->start($request->user(), $ticket)->toApi(), 'Layanan dimulai.');
    }

    public function complete(Request $request, QueueTicket $ticket)
    {
        return ApiResponse::ok($this->queues->complete($request->user(), $ticket)->toApi(), 'Layanan selesai.');
    }

    public function checkIn(Request $request, QueueTicket $ticket)
    {
        return ApiResponse::ok($this->queues->checkIn($request->user(), $ticket, null, true)->toApi(), 'Pasien ditandai hadir.');
    }

    public function checkInCode(Request $request)
    {
        $data = $request->validate(['branch_id' => ['required', 'integer', 'exists:branches,id']]);
        $branch = Branch::findOrFail($data['branch_id']);
        $this->authorizeBranch($request, $branch);

        return ApiResponse::ok(['code' => CheckInCode::forBranch($branch), 'date' => now($branch->timezone)->toDateString()]);
    }

    public function stats(Request $request)
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
        ]);
        $branch = Branch::findOrFail($data['branch_id']);
        $this->authorizeBranch($request, $branch);
        $service = isset($data['service_id']) ? Service::findOrFail($data['service_id']) : null;

        return ApiResponse::ok($this->queues->stats($branch, $service));
    }

    private function authorizeBranch(Request $request, Branch $branch): void
    {
        if (! $request->user()->canOperateBranch($branch)) {
            throw new ApiException('Anda tidak berwenang mengakses cabang ini.', 403);
        }
    }
}
