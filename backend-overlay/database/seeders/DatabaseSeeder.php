<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Role;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\Subscription;
use App\Models\User;
use App\Services\ScheduleSync;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * DATA PENGEMBANGAN SEMENTARA (Aulya Medical Center) — kata sandi akun demo: "password".
 * Jangan dijalankan di produksi.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = collect(RoleName::cases())->mapWithKeys(fn ($r) => [$r->value => Role::firstOrCreate(['name' => $r->value])->id]);

        $make = function (string $email, string $name, RoleName $role, ?int $business = null) use ($roles): User {
            $u = new User(['name' => $name, 'email' => $email, 'password' => 'password']);
            $u->role_id = $roles[$role->value];
            $u->business_id = $business;
            $u->save();

            return $u;
        };

        $make('superadmin@antreva.test', 'Super Admin ANTREVA', RoleName::SuperAdmin);
        $make('customer@antreva.test', 'Pasien Demo', RoleName::Customer);

        $biz = Business::create([
            'name' => 'Aulya Medical Center', 'slug' => 'aulya-medical-center', 'category' => 'clinic', 'status' => 'active',
            'settings' => ['grace_minutes' => 15, 'slot_capacity' => 2, 'tagline' => 'Dokter Keluarga'],
        ]);
        Subscription::create(['business_id' => $biz->id, 'plan' => 'pro', 'status' => 'active', 'starts_at' => now(), 'ends_at' => now()->addYear(), 'limits' => ['branches' => 20, 'services' => 50, 'tickets_per_day' => 5000]]);
        $make('admin@aulya.test', 'Admin Aulya', RoleName::BusinessAdmin, $biz->id);

        $surabayaHours = [0 => [8, 14], 1 => [8, 21], 2 => [8, 21], 3 => [8, 21], 4 => [8, 21], 5 => [8, 21], 6 => [8, 20]];
        $sidoarjoHours = [1 => [8, 20], 2 => [8, 20], 3 => [8, 20], 4 => [8, 20], 5 => [8, 20], 6 => [8, 20]];

        $branches = collect([
            ['Aulya Medical Center Surabaya', 'Jl. Arunika Medika No. 18, Surabaya, Jawa Timur', '0812-0000-0000', $surabayaHours],
            ['Aulya Medical Center Sidoarjo', 'Jl. Pahlawan Medika No. 25, Sidoarjo, Jawa Timur', '0812-0000-0001', $sidoarjoHours],
        ])->map(fn ($b) => Branch::create([
            'business_id' => $biz->id, 'name' => $b[0], 'address' => $b[1], 'phone' => $b[2],
            'timezone' => 'Asia/Jakarta', 'status' => 'active', 'operating_hours' => $b[3],
        ]));

        $services = collect([
            ['Poli Umum', 'U', 15, 'Pemeriksaan kesehatan umum, konsultasi penyakit, dan keluhan sehari-hari.'],
            ['Poli Gigi', 'G', 30, 'Pemeriksaan, konsultasi, dan perawatan gigi serta mulut.'],
            ['Poli KIA', 'K', 25, 'Pelayanan kesehatan ibu dan anak, termasuk pemeriksaan kehamilan.'],
            ['Poli Gizi', 'Z', 20, 'Konsultasi gizi dan rekomendasi pola makan.'],
            ['Poli Imunisasi', 'I', 15, 'Imunisasi dan konsultasi vaksinasi untuk anak maupun dewasa.'],
        ])->map(fn ($s) => Service::create([
            'business_id' => $biz->id, 'name' => $s[0], 'prefix' => $s[1], 'duration_minutes' => $s[2], 'description' => $s[3], 'is_active' => true,
        ]));

        foreach ($branches as $branch) {
            foreach ($services as $svc) {
                DB::table('branch_service')->insert(['branch_id' => $branch->id, 'service_id' => $svc->id, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
            ScheduleSync::syncBranch($branch->load('business'));
        }

        foreach ($branches as $i => $branch) {
            $staff = $make($i === 0 ? 'staff@aulya.test' : 'staff2@aulya.test', 'Petugas Loket '.($i === 0 ? 'Surabaya' : 'Sidoarjo'), RoleName::Staff, $biz->id);
            StaffProfile::create(['user_id' => $staff->id, 'branch_id' => $branch->id, 'position' => 'Petugas Loket', 'counter_label' => 'Loket 1', 'active' => true]);
        }
    }
}
