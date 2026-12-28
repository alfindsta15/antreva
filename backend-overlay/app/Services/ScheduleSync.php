<?php

namespace App\Services;

use App\Models\Branch;
use Illuminate\Support\Facades\DB;

/**
 * Menyelaraskan service_schedules (dipakai booking) dengan jam operasional cabang
 * (branches.operating_hours: {"0":[8,14],"1":[8,21],...}, 0 = Minggu, hari libur tidak ada).
 */
class ScheduleSync
{
    public static function syncBranch(Branch $branch): void
    {
        $hours = $branch->operating_hours ?? [];
        $capacity = (int) (data_get($branch->business?->settings, 'slot_capacity') ?: config('antreva.slot_capacity', 2));
        $serviceIds = DB::table('branch_service')->where('branch_id', $branch->id)->where('is_active', true)->pluck('service_id');

        DB::transaction(function () use ($branch, $hours, $capacity, $serviceIds) {
            DB::table('service_schedules')->where('branch_id', $branch->id)->delete();
            $rows = [];
            foreach ($serviceIds as $sid) {
                foreach ($hours as $weekday => $range) {
                    if (! is_array($range)) {
                        continue;
                    }
                    $rows[] = [
                        'branch_id' => $branch->id, 'service_id' => $sid, 'weekday' => (int) $weekday,
                        'open_time' => sprintf('%02d:00:00', $range[0]), 'close_time' => sprintf('%02d:00:00', $range[1]),
                        'slot_minutes' => 30, 'capacity_per_slot' => $capacity,
                        'created_at' => now(), 'updated_at' => now(),
                    ];
                }
            }
            if ($rows) {
                DB::table('service_schedules')->insert($rows);
            }
        });
    }
}
