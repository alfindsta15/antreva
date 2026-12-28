<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\QueueStatus;
use App\Models\Branch;
use App\Models\QueueTicket;
use App\Models\Service;
use App\Support\ApiResponse;
use App\Support\ResolvesBusiness;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ReportController extends Controller
{
    use ResolvesBusiness;

    public function index(Request $request)
    {
        $bid = $this->businessId($request);
        $range = $request->validate(['range' => ['nullable', 'in:today,7,all']])['range'] ?? 'today';
        $branches = Branch::where('business_id', $bid)->get();

        $q = QueueTicket::whereIn('branch_id', $branches->pluck('id'));
        if ($range === 'today') {
            $q->where('queue_date', now('Asia/Jakarta')->toDateString());
        } elseif ($range === '7') {
            $q->where('queue_date', '>=', now('Asia/Jakarta')->subDays(6)->toDateString());
        }
        $tickets = $q->get();

        $services = Service::where('business_id', $bid)->get();

        return ApiResponse::ok([
            'range' => $range,
            'by_service' => $services->map(fn ($s) => $this->row($s->name, $tickets->where('service_id', $s->id)))->values(),
            'by_branch' => $branches->map(fn ($b) => $this->row($b->name, $tickets->where('branch_id', $b->id)))->values(),
        ]);
    }

    private function row(string $label, $items): array
    {
        $noShow = fn ($t) => str_starts_with((string) $t->cancel_reason, 'Tidak hadir');
        $avg = fn ($c) => $c->isEmpty() ? 0 : round($c->avg(), 1);

        return [
            'label' => $label,
            'total' => $items->count(),
            'done' => $items->where('status', QueueStatus::Completed)->count(),
            'cancel' => $items->filter(fn ($t) => $t->status === QueueStatus::Cancelled && ! $noShow($t))->count(),
            'no_show' => $items->filter($noShow)->count(),
            'avg_wait_minutes' => $avg($items->filter(fn ($t) => $t->called_at)->map(fn ($t) => $t->created_at->diffInSeconds($t->called_at) / 60)),
            'avg_service_minutes' => $avg($items->filter(fn ($t) => $t->serving_at && $t->completed_at)->map(fn ($t) => $t->serving_at->diffInSeconds($t->completed_at) / 60)),
        ];
    }
}
