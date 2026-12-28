<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AppointmentService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    public function book(User $customer, Branch $branch, Service $service, Carbon $startsLocal): Appointment
    {
        $appt = DB::transaction(function () use ($customer, $branch, $service, $startsLocal) {
            [$start, $end] = $this->validateSlot($customer->id, $branch, $service, $startsLocal, null);

            return Appointment::create([
                'branch_id' => $branch->id,
                'service_id' => $service->id,
                'customer_id' => $customer->id,
                'starts_at' => $start,
                'ends_at' => $end,
                'status' => 'booked',
            ]);
        });

        $this->notifications->send($customer, 'booking_confirmed', 'Booking dikonfirmasi', 'Jadwal Anda: '.$startsLocal->format('d M Y H:i'), ['appointment_id' => $appt->id]);

        return $appt;
    }

    public function reschedule(User $actor, Appointment $appt, Carbon $newStartLocal): Appointment
    {
        $result = DB::transaction(function () use ($actor, $appt, $newStartLocal) {
            $a = Appointment::with(['branch', 'service'])->whereKey($appt->id)->lockForUpdate()->firstOrFail();
            if ((int) $a->customer_id !== (int) $actor->id) {
                throw new ApiException('Anda tidak berwenang mengubah booking ini.', 403);
            }
            if ($a->status !== 'booked') {
                throw new ApiException('Hanya booking aktif yang dapat dijadwalkan ulang.', 409);
            }
            [$start, $end] = $this->validateSlot($a->customer_id, $a->branch, $a->service, $newStartLocal, $a->id);
            $a->update(['starts_at' => $start, 'ends_at' => $end, 'reminder_sent_at' => null]);

            return $a;
        });

        $this->notifications->send($actor, 'booking_rescheduled', 'Booking dijadwalkan ulang', 'Jadwal baru: '.$newStartLocal->format('d M Y H:i'), ['appointment_id' => $result->id]);

        return $result;
    }

    public function cancel(User $actor, Appointment $appt): Appointment
    {
        $result = DB::transaction(function () use ($actor, $appt) {
            $a = Appointment::whereKey($appt->id)->lockForUpdate()->firstOrFail();
            if ((int) $a->customer_id !== (int) $actor->id) {
                throw new ApiException('Anda tidak berwenang membatalkan booking ini.', 403);
            }
            if ($a->status !== 'booked') {
                throw new ApiException('Booking tidak dapat dibatalkan.', 409);
            }
            $a->update(['status' => 'cancelled']);

            return $a;
        });

        $this->notifications->send($actor, 'booking_cancelled', 'Booking dibatalkan', '', ['appointment_id' => $result->id]);

        return $result;
    }

    /** @return array{0: Carbon, 1: Carbon} waktu mulai/selesai dalam UTC (zona waktu penyimpanan) */
    private function validateSlot(int $customerId, Branch $branch, Service $service, Carbon $startLocal, ?int $ignoreId): array
    {
        $startLocal = $startLocal->copy()->setTimezone($branch->timezone);
        $endLocal = $startLocal->copy()->addMinutes($service->duration_minutes);

        if ($startLocal->isPast()) {
            throw new ApiException('Waktu booking sudah lewat.', 422);
        }

        // Kunci baris jadwal agar pemeriksaan kapasitas serial per slot.
        $schedule = DB::table('service_schedules')
            ->where('branch_id', $branch->id)
            ->where('service_id', $service->id)
            ->where('weekday', $startLocal->dayOfWeek)
            ->where('open_time', '<=', $startLocal->format('H:i:s'))
            ->where('close_time', '>=', $endLocal->format('H:i:s'))
            ->lockForUpdate()
            ->first();

        if (! $schedule) {
            throw new ApiException('Waktu di luar jam operasional layanan.', 422);
        }

        [$h, $m] = array_map('intval', explode(':', $schedule->open_time));
        $offset = ($startLocal->hour * 60 + $startLocal->minute) - ($h * 60 + $m);
        if ($offset % max(1, (int) $schedule->slot_minutes) !== 0) {
            throw new ApiException('Waktu tidak sesuai dengan slot yang tersedia.', 422);
        }

        $start = $startLocal->copy()->utc();
        $end = $endLocal->copy()->utc();

        $overlap = fn () => Appointment::where('status', 'booked')
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId));

        if ($overlap()->where('branch_id', $branch->id)->where('service_id', $service->id)->count() >= $schedule->capacity_per_slot) {
            throw new ApiException('Slot waktu sudah penuh.', 409);
        }
        if ($overlap()->where('customer_id', $customerId)->exists()) {
            throw new ApiException('Anda sudah memiliki booking pada waktu yang bertabrakan.', 409);
        }

        return [$start, $end];
    }
}
