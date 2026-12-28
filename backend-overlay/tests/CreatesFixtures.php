<?php

namespace Tests;

use App\Enums\RoleName;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Role;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

trait CreatesFixtures
{
    protected function makeUser(RoleName $role, ?int $businessId = null, array $attrs = []): User
    {
        $u = User::factory()->make($attrs);
        $u->password = $attrs['password'] ?? 'password123';
        $u->role_id = Role::firstOrCreate(['name' => $role->value])->id;
        $u->business_id = $businessId;
        $u->save();

        return $u;
    }

    /** @return array{business: Business, branch: Branch, service: Service} */
    protected function makeQueueWorld(string $slug = 'klinik', string $prefix = 'A'): array
    {
        $business = Business::create(['name' => ucfirst($slug), 'slug' => $slug, 'category' => 'clinic', 'status' => 'active']);
        $branch = Branch::create(['business_id' => $business->id, 'name' => 'Pusat', 'timezone' => 'Asia/Jakarta', 'status' => 'active']);
        $service = Service::create(['business_id' => $business->id, 'name' => 'Poli Umum', 'prefix' => $prefix, 'duration_minutes' => 10, 'is_active' => true]);
        DB::table('branch_service')->insert(['branch_id' => $branch->id, 'service_id' => $service->id, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        return compact('business', 'branch', 'service');
    }

    protected function makeStaff(Branch $branch): User
    {
        $staff = $this->makeUser(RoleName::Staff, $branch->business_id);
        StaffProfile::create(['user_id' => $staff->id, 'branch_id' => $branch->id, 'active' => true]);

        return $staff;
    }

    protected function schedule(Branch $branch, Service $service, int $weekday, int $capacity = 1): void
    {
        DB::table('service_schedules')->insert([
            'branch_id' => $branch->id, 'service_id' => $service->id, 'weekday' => $weekday,
            'open_time' => '08:00:00', 'close_time' => '16:00:00', 'slot_minutes' => 30, 'capacity_per_slot' => $capacity,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
