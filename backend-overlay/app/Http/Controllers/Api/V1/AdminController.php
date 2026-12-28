<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\QueueStatus;
use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\QueueTicket;
use App\Models\Service;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AdminController extends Controller
{
    /** Ringkasan bisnis: super_admin melihat seluruh platform, admin lain hanya bisnisnya. */
    public function overview(Request $request)
    {
        $user = $request->user();
        $scope = fn ($q) => $user->hasRole(RoleName::SuperAdmin) ? $q : $q->whereIn('branch_id', Branch::where('business_id', $user->business_id)->select('id'));

        $tickets = $scope(QueueTicket::query());
        $completed = (clone $tickets)->where('status', QueueStatus::Completed->value);
        $waits = (clone $tickets)->whereNotNull('called_at')->latest('id')->limit(500)->get(['created_at', 'called_at'])
            ->map(fn ($t) => $t->created_at->diffInSeconds($t->called_at) / 60);

        return ApiResponse::ok([
            'total_customers' => (clone $tickets)->distinct()->count('customer_id'),
            'active_queues' => (clone $tickets)->whereIn('status', QueueStatus::active())->count(),
            'completed_services' => $completed->count(),
            'average_wait_minutes' => $waits->isEmpty() ? 0 : round($waits->avg(), 1),
            'no_show' => (clone $tickets)->where('cancel_reason', 'like', 'Tidak hadir%')->count(),
            'today_by_service' => Service::when(! $user->hasRole(RoleName::SuperAdmin), fn ($q) => $q->where('business_id', $user->business_id))
                ->get()->map(fn ($s) => [
                    'service_id' => $s->id, 'name' => $s->name,
                    'total' => $scope(QueueTicket::query())->where('service_id', $s->id)->where('queue_date', now('Asia/Jakarta')->toDateString())->count(),
                ])->values(),
            'branch_performance' => $scope(QueueTicket::query()->where('status', QueueStatus::Completed->value))
                ->selectRaw('branch_id, count(*) as completed')->groupBy('branch_id')->get(),
        ]);
    }

    public function auditLogs(Request $request)
    {
        $user = $request->user();
        $q = AuditLog::query()->when(! $user->hasRole(RoleName::SuperAdmin), fn ($q) => $q->where('business_id', $user->business_id));

        return ApiResponse::paginated($q->orderByDesc('id')->paginate(50), fn ($l) => $l->only(['id', 'actor_id', 'action', 'entity_type', 'entity_id', 'created_at']));
    }
}
