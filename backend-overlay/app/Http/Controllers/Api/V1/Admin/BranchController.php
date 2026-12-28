<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\ApiException;
use App\Models\Branch;
use App\Services\ScheduleSync;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use App\Support\ResolvesBusiness;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class BranchController extends Controller
{
    use ResolvesBusiness;

    public function index(Request $request)
    {
        $branches = Branch::where('business_id', $this->businessId($request))->orderBy('id')->get();

        return ApiResponse::ok($branches->map(fn ($b) => $this->present($b))->values());
    }

    public function update(Request $request, Branch $branch)
    {
        $this->ensureOwned($branch, $this->businessId($request));
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'min:3', 'max:120'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'status' => ['sometimes', 'in:active,inactive'],
        ]);
        $old = $branch->only(array_keys($data));
        $branch->fill($data)->save();
        AuditLogger::record($request, 'branch.update', 'branch', $branch->id, $old, $data, $branch->business_id);

        return ApiResponse::ok($this->present($branch), 'Cabang diperbarui.');
    }

    /** Body: {"hours": {"0": null, "1": [8,21], ...}}; null = libur. */
    public function updateHours(Request $request, Branch $branch)
    {
        $this->ensureOwned($branch, $this->businessId($request));
        $request->validate(['hours' => ['required', 'array']]);

        $out = [];
        foreach (range(0, 6) as $wd) {
            $range = $request->input("hours.$wd");
            if ($range === null) {
                continue;
            }
            if (! is_array($range) || count($range) !== 2 || ! is_numeric($range[0]) || ! is_numeric($range[1])
                || (int) $range[0] != $range[0] || (int) $range[1] != $range[1]) {
                throw new ApiException("Jam hari ke-$wd tidak valid.", 422, ["hours.$wd" => ['Format [buka, tutup] dalam jam bulat.']]);
            }
            [$open, $close] = [(int) $range[0], (int) $range[1]];
            if ($open < 0 || $close > 24 || $open >= $close) {
                throw new ApiException("Jam hari ke-$wd tidak valid (buka harus lebih awal dari tutup, 0 sampai 24).", 422);
            }
            $out[$wd] = [$open, $close];
        }

        $old = $branch->operating_hours ?? [];
        $branch->update(['operating_hours' => $out]);
        ScheduleSync::syncBranch($branch->fresh('business'));
        AuditLogger::record($request, 'branch.hours', 'branch', $branch->id, $old, $out, $branch->business_id);

        return ApiResponse::ok($this->present($branch->fresh()), 'Jam operasional disimpan.');
    }

    private function present(Branch $b): array
    {
        return $b->only(['id', 'business_id', 'name', 'address', 'phone', 'status', 'timezone', 'operating_hours']);
    }
}
