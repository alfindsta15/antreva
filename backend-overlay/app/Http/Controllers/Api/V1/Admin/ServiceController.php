<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\QueueStatus;
use App\Exceptions\ApiException;
use App\Models\Branch;
use App\Models\QueueTicket;
use App\Models\Service;
use App\Services\ScheduleSync;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use App\Support\ResolvesBusiness;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class ServiceController extends Controller
{
    use ResolvesBusiness;

    public function index(Request $request)
    {
        $items = Service::where('business_id', $this->businessId($request))->orderBy('id')->get();

        return ApiResponse::ok($items->map(fn ($s) => $this->present($s))->values());
    }

    public function store(Request $request)
    {
        $bid = $this->businessId($request);
        $v = $this->validated($request, $bid, null);

        $service = DB::transaction(function () use ($bid, $v) {
            $service = Service::create(['business_id' => $bid, 'is_active' => true] + $v);
            $branches = Branch::with('business')->where('business_id', $bid)->get();
            foreach ($branches as $b) {
                DB::table('branch_service')->insert(['branch_id' => $b->id, 'service_id' => $service->id, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
                ScheduleSync::syncBranch($b);
            }

            return $service;
        });
        AuditLogger::record($request, 'service.create', 'service', $service->id, [], $v, $bid);

        return ApiResponse::ok($this->present($service), 'Poli ditambahkan.', 201);
    }

    public function update(Request $request, Service $service)
    {
        $bid = $this->businessId($request);
        $this->ensureOwned($service, $bid);
        $v = $this->validated($request, $bid, $service->id);

        if ($v['prefix'] !== $service->prefix && QueueTicket::where('service_id', $service->id)->exists()) {
            throw new ApiException('Awalan tidak dapat diubah karena poli ini sudah memiliki antrian.', 409);
        }
        $old = $service->only(array_keys($v));
        $service->update($v);
        AuditLogger::record($request, 'service.update', 'service', $service->id, $old, $v, $bid);

        return ApiResponse::ok($this->present($service), 'Poli diperbarui.');
    }

    public function toggle(Request $request, Service $service)
    {
        $bid = $this->businessId($request);
        $this->ensureOwned($service, $bid);

        if ($service->is_active) {
            if (Service::where('business_id', $bid)->where('is_active', true)->count() <= 1) {
                throw new ApiException('Minimal satu poli harus aktif.', 409);
            }
            if (QueueTicket::where('service_id', $service->id)->whereIn('status', QueueStatus::active())->exists()) {
                throw new ApiException('Masih ada antrian aktif di poli ini.', 409);
            }
        }
        $service->update(['is_active' => ! $service->is_active]);
        AuditLogger::record($request, $service->is_active ? 'service.activate' : 'service.deactivate', 'service', $service->id, [], [], $bid);

        return ApiResponse::ok($this->present($service), 'Status poli diperbarui.');
    }

    private function validated(Request $request, int $bid, ?int $ignoreId): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'prefix' => ['required', 'string', 'size:1', 'alpha'],
            'duration_minutes' => ['required', 'integer', 'between:5,120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $data['prefix'] = strtoupper($data['prefix']);
        $data['name'] = trim($data['name']);

        $others = Service::where('business_id', $bid)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId));
        if ((clone $others)->where('prefix', $data['prefix'])->exists()) {
            throw new ApiException('Awalan '.$data['prefix'].' sudah dipakai poli lain.', 422, ['prefix' => ['Awalan sudah dipakai.']]);
        }
        if ((clone $others)->whereRaw('lower(name) = ?', [mb_strtolower($data['name'])])->exists()) {
            throw new ApiException('Nama poli sudah ada.', 422, ['name' => ['Nama sudah dipakai.']]);
        }

        return $data;
    }

    private function present(Service $s): array
    {
        return ['id' => $s->id, 'name' => $s->name, 'prefix' => $s->prefix, 'duration_minutes' => $s->duration_minutes,
            'description' => $s->description, 'is_active' => (bool) $s->is_active];
    }
}
