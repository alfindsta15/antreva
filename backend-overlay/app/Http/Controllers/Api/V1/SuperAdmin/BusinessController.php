<?php

namespace App\Http\Controllers\Api\V1\SuperAdmin;

use App\Enums\RoleName;
use App\Models\Business;
use App\Models\QueueTicket;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** Pengelolaan klinik penyewa (SaaS) oleh super admin platform. */
class BusinessController extends Controller
{
    public function index()
    {
        $items = Business::with('branches')->orderBy('id')->get()->map(function (Business $b) {
            $sub = Subscription::where('business_id', $b->id)->latest('id')->first();

            return [
                'id' => $b->id, 'name' => $b->name, 'slug' => $b->slug, 'category' => $b->category, 'status' => $b->status,
                'branches' => $b->branches->count(),
                'plan' => $sub?->plan, 'subscription_status' => $sub?->status, 'subscription_ends_at' => $sub?->ends_at?->toIso8601String(),
            ];
        });

        return ApiResponse::ok($items->values());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'slug' => ['nullable', 'alpha_dash', 'max:60', 'unique:businesses,slug'],
            'category' => ['required', 'in:clinic,bank,workshop,salon,gov,other'],
            'plan' => ['required', 'in:free,basic,pro'],
            'admin_name' => ['required', 'string', 'min:2', 'max:120'],
            'admin_email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'admin_password' => ['required', Password::min(8)],
        ]);

        $business = DB::transaction(function () use ($data) {
            $b = Business::create([
                'name' => $data['name'], 'slug' => $data['slug'] ?? Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
                'category' => $data['category'], 'status' => 'active',
                'settings' => ['grace_minutes' => 15, 'slot_capacity' => 2],
            ]);
            $admin = new User(['name' => $data['admin_name'], 'email' => $data['admin_email'], 'password' => $data['admin_password']]);
            $admin->role_id = Role::firstOrCreate(['name' => RoleName::BusinessAdmin->value])->id;
            $admin->business_id = $b->id;
            $admin->save();
            Subscription::create([
                'business_id' => $b->id, 'plan' => $data['plan'], 'status' => 'active',
                'starts_at' => now(), 'ends_at' => now()->addMonth(), 'limits' => $this->limits($data['plan']),
            ]);

            return $b;
        });
        AuditLogger::record($request, 'business.create', 'business', $business->id, [], ['name' => $business->name, 'plan' => $data['plan']], $business->id);

        return ApiResponse::ok(['id' => $business->id, 'slug' => $business->slug], 'Klinik dibuat.', 201);
    }

    public function update(Request $request, Business $business)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'min:3', 'max:120'],
            'status' => ['sometimes', 'in:active,suspended'],
            'plan' => ['sometimes', 'in:free,basic,pro'],
            'extend_months' => ['sometimes', 'integer', 'between:1,36'],
        ]);

        DB::transaction(function () use ($business, $data) {
            $business->fill(collect($data)->only(['name', 'status'])->all())->save();
            if (isset($data['plan']) || isset($data['extend_months'])) {
                $sub = Subscription::where('business_id', $business->id)->latest('id')->first();
                $plan = $data['plan'] ?? $sub?->plan ?? 'basic';
                $base = ($sub?->ends_at && $sub->ends_at->isFuture()) ? $sub->ends_at : now();
                Subscription::create([
                    'business_id' => $business->id, 'plan' => $plan, 'status' => 'active', 'starts_at' => now(),
                    'ends_at' => $base->copy()->addMonths($data['extend_months'] ?? 1), 'limits' => $this->limits($plan),
                ]);
            }
        });
        AuditLogger::record($request, 'business.update', 'business', $business->id, [], $data, $business->id);

        return ApiResponse::ok(null, 'Klinik diperbarui.');
    }

    public function overview()
    {
        return ApiResponse::ok([
            'businesses' => Business::count(),
            'active_businesses' => Business::where('status', 'active')->count(),
            'tickets_today' => QueueTicket::where('queue_date', now('Asia/Jakarta')->toDateString())->count(),
            'users' => User::count(),
        ]);
    }

    private function limits(string $plan): array
    {
        return match ($plan) {
            'free' => ['branches' => 1, 'services' => 3, 'tickets_per_day' => 50],
            'basic' => ['branches' => 3, 'services' => 10, 'tickets_per_day' => 300],
            default => ['branches' => 20, 'services' => 50, 'tickets_per_day' => 5000],
        };
    }
}
