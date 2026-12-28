<?php

namespace App\Services;

use App\Enums\QueueStatus;
use App\Events\TicketUpdated;
use App\Exceptions\ApiException;
use App\Models\Branch;
use App\Models\QueueTicket;
use App\Models\QueueTicketEvent;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class QueueService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    /**
     * Mengambil nomor antrian. Aman terhadap request paralel:
     *  1. transaksi DB, 2. baris counter dikunci (SELECT ... FOR UPDATE),
     *  3. unique index (branch, service, tanggal, urutan) sebagai pengaman akhir,
     *  4. partial unique index mencegah tiket aktif ganda per pelanggan+layanan.
     */
    public function issue(User $customer, Branch $branch, Service $service, string $source = 'app', ?int $appointmentId = null): QueueTicket
    {
        $this->assertAvailable($branch, $service);

        $active = QueueTicket::where('customer_id', $customer->id)
            ->where('service_id', $service->id)
            ->whereIn('status', QueueStatus::active())
            ->exists();
        if ($active) {
            throw new ApiException('Anda sudah memiliki antrian aktif untuk layanan ini.', 409);
        }

        $date = now($branch->timezone)->toDateString();

        try {
            $ticket = DB::transaction(function () use ($customer, $branch, $service, $source, $appointmentId, $date) {
                DB::table('queue_counters')->insertOrIgnore([
                    'branch_id' => $branch->id,
                    'service_id' => $service->id,
                    'queue_date' => $date,
                    'last_number' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $counter = DB::table('queue_counters')
                    ->where('branch_id', $branch->id)
                    ->where('service_id', $service->id)
                    ->where('queue_date', $date)
                    ->lockForUpdate()
                    ->first();

                $limit = $this->dailyLimit($branch, $service);
                if ($limit !== null && $counter->last_number >= $limit) {
                    throw new ApiException('Kuota antrian hari ini sudah penuh.', 409);
                }

                $next = $counter->last_number + 1;
                DB::table('queue_counters')->where('id', $counter->id)->update(['last_number' => $next, 'updated_at' => now()]);

                $ticket = QueueTicket::create([
                    'branch_id' => $branch->id,
                    'service_id' => $service->id,
                    'customer_id' => $customer->id,
                    'queue_date' => $date,
                    'sequence_number' => $next,
                    'display_number' => sprintf('%s-%03d', $service->prefix, $next),
                    'status' => QueueStatus::Waiting,
                    'source' => $source,
                    'appointment_id' => $appointmentId,
                ]);

                $this->logEvent($ticket, null, QueueStatus::Waiting, $customer);

                return $ticket;
            });
        } catch (UniqueConstraintViolationException) {
            throw new ApiException('Anda sudah memiliki antrian aktif untuk layanan ini.', 409);
        }

        $this->notifications->send($customer, 'queue_assigned', 'Nomor antrian Anda '.$ticket->display_number,
            'Pantau posisi antrian Anda secara real-time.', ['ticket_id' => $ticket->id]);
        event(new TicketUpdated($ticket));

        return $ticket;
    }

    /**
     * Memanggil nomor terkecil yang SUDAH check-in. Nomor yang belum hadir dan terlewati
     * diberi batas waktu (grace_minutes) sebelum dibatalkan oleh sweep().
     */
    public function callNext(User $actor, Branch $branch, Service $service): QueueTicket
    {
        $this->assertCanOperate($actor, $branch);
        $this->sweep();
        $date = now($branch->timezone)->toDateString();

        [$ticket, $passed] = DB::transaction(function () use ($actor, $branch, $service, $date) {
            $busy = QueueTicket::where('branch_id', $branch->id)
                ->where('service_id', $service->id)
                ->where('queue_date', $date)
                ->where('served_by', $actor->id)
                ->whereIn('status', [QueueStatus::Called->value, QueueStatus::Serving->value])
                ->exists();
            if ($busy) {
                throw new ApiException('Selesaikan atau lewati antrian yang sedang dipanggil terlebih dahulu.', 409);
            }

            $waiting = QueueTicket::where('branch_id', $branch->id)
                ->where('service_id', $service->id)
                ->where('queue_date', $date)
                ->where('status', QueueStatus::Waiting->value);

            $ticket = (clone $waiting)->whereNotNull('arrived_at')
                ->orderBy('sequence_number')
                ->lock('for update skip locked')
                ->first();

            if (! $ticket) {
                $count = (clone $waiting)->count();
                if ($count > 0) {
                    throw new ApiException("$count antrian menunggu, tetapi belum ada yang tiba dan check-in di klinik.", 409);
                }
                throw new ApiException('Tidak ada antrian yang menunggu.', 404);
            }

            $ticket->update(['status' => QueueStatus::Called, 'called_at' => now(), 'served_by' => $actor->id]);
            $this->logEvent($ticket, QueueStatus::Waiting, QueueStatus::Called, $actor);

            $passed = (clone $waiting)->whereNull('arrived_at')->whereNull('passed_at')
                ->where('sequence_number', '<', $ticket->sequence_number)->get();
            foreach ($passed as $p) {
                $p->update(['passed_at' => now()]);
            }

            return [$ticket, $passed];
        });

        $grace = $this->graceMinutes($branch);
        foreach ($passed as $p) {
            $this->notifications->send($p->customer_id, 'queue_passed', 'Giliran Anda terlewati',
                "Check-in dalam $grace menit atau nomor {$p->display_number} dibatalkan.", ['ticket_id' => $p->id]);
        }
        $this->afterChange($ticket, 'queue_called', 'Giliran Anda!', 'Nomor '.$ticket->display_number.' dipanggil. Silakan menuju loket.');
        $this->notifyUpcoming($ticket);

        return $ticket->refresh();
    }

    /** Check-in pasien (kode kehadiran harian) atau konfirmasi oleh staf. */
    public function checkIn(User $actor, QueueTicket $ticket, ?string $code, bool $byStaff = false): QueueTicket
    {
        $result = DB::transaction(function () use ($actor, $ticket, $code, $byStaff) {
            $t = $this->lock($ticket);
            if ($byStaff) {
                $this->assertCanOperate($actor, $t->branch);
            } else {
                if ((int) $t->customer_id !== (int) $actor->id) {
                    throw new ApiException('Anda tidak berwenang mengakses antrian ini.', 403);
                }
                if (trim((string) $code) !== CheckInCode::forBranch($t->branch, $t->queue_date)) {
                    throw new ApiException('Kode kehadiran salah. Cek kode di meja pendaftaran klinik.', 422);
                }
            }
            if ($t->status !== QueueStatus::Waiting) {
                throw new ApiException('Check-in hanya untuk antrian yang menunggu.', 409);
            }
            if ($t->arrived_at !== null) {
                throw new ApiException('Antrian ini sudah check-in.', 409);
            }
            $t->update(['arrived_at' => now(), 'passed_at' => null]);
            $this->logEvent($t, QueueStatus::Waiting, QueueStatus::Waiting, $actor, ['check_in' => $byStaff ? 'staff' : 'code']);

            return $t;
        });

        $this->notifications->send($result->customer_id, 'queue_checked_in', 'Check-in berhasil', 'Anda tercatat hadir di klinik. Tunggu panggilan.', ['ticket_id' => $result->id]);
        event(new TicketUpdated($result));

        return $result;
    }

    /**
     * Dijalankan terjadwal (queue:sweep, tiap menit): membatalkan tiket kedaluwarsa dan
     * tiket terlewati yang tidak check-in sampai batas waktu.
     */
    public function sweep(): int
    {
        $count = 0;
        QueueTicket::with('branch.business')->where('status', QueueStatus::Waiting->value)
            ->chunkById(200, function ($tickets) use (&$count) {
                foreach ($tickets as $t) {
                    $today = now($t->branch->timezone)->toDateString();
                    $grace = $this->graceMinutes($t->branch);
                    if ((string) $t->queue_date < $today) {
                        $count += $this->systemCancel($t, 'Kedaluwarsa (hari berganti)') ? 1 : 0;
                    } elseif ($t->arrived_at === null && $t->passed_at !== null && $t->passed_at->lt(now()->subMinutes($grace))) {
                        if ($this->systemCancel($t, 'Tidak hadir saat gilirannya terlewati')) {
                            $count++;
                            $this->notifications->send($t->customer_id, 'queue_no_show', 'Antrian dibatalkan',
                                "Nomor {$t->display_number} dibatalkan karena Anda tidak hadir.", ['ticket_id' => $t->id]);
                        }
                    }
                }
            });

        return $count;
    }

    private function systemCancel(QueueTicket $t, string $reason): bool
    {
        $done = DB::transaction(function () use ($t, $reason) {
            $x = QueueTicket::whereKey($t->id)->lockForUpdate()->first();
            if (! $x || $x->status !== QueueStatus::Waiting) {
                return false;
            }
            $x->update(['status' => QueueStatus::Cancelled, 'cancel_reason' => $reason]);
            $this->logEvent($x, QueueStatus::Waiting, QueueStatus::Cancelled, null, ['system' => true]);

            return true;
        });
        if ($done) {
            event(new TicketUpdated($t->fresh()));
        }

        return $done;
    }

    private function graceMinutes(Branch $branch): int
    {
        return (int) (data_get($branch->business?->settings, 'grace_minutes') ?: config('antreva.grace_minutes', 15));
    }

    public function recall(User $actor, QueueTicket $ticket): QueueTicket
    {
        return DB::transaction(function () use ($actor, $ticket) {
            $t = $this->lock($ticket);
            $this->assertCanOperate($actor, $t->branch);
            if ($t->status !== QueueStatus::Called) {
                throw new ApiException('Hanya antrian berstatus "called" yang dapat dipanggil ulang.', 409);
            }
            $t->update(['recall_count' => $t->recall_count + 1, 'called_at' => now()]);
            $this->logEvent($t, QueueStatus::Called, QueueStatus::Called, $actor, ['recall' => $t->recall_count]);
            $this->afterChange($t, 'queue_called', 'Anda dipanggil kembali', 'Nomor '.$t->display_number.' dipanggil ulang.');

            return $t;
        });
    }

    public function skip(User $actor, QueueTicket $ticket, string $reason): QueueTicket
    {
        return $this->transition($actor, $ticket, QueueStatus::Skipped, ['skip_reason' => $reason], ['reason' => $reason]);
    }

    public function start(User $actor, QueueTicket $ticket): QueueTicket
    {
        return $this->transition($actor, $ticket, QueueStatus::Serving, ['serving_at' => now()]);
    }

    public function complete(User $actor, QueueTicket $ticket): QueueTicket
    {
        return $this->transition($actor, $ticket, QueueStatus::Completed, ['completed_at' => now()]);
    }

    public function cancel(User $actor, QueueTicket $ticket, ?string $reason = null): QueueTicket
    {
        return $this->transition($actor, $ticket, QueueStatus::Cancelled, ['cancel_reason' => $reason], [], false);
    }

    /** Data tracking untuk pelanggan: nomor berjalan, jumlah di depan, estimasi tunggu, progres. */
    public function tracking(QueueTicket $ticket): array
    {
        $base = QueueTicket::where('branch_id', $ticket->branch_id)
            ->where('service_id', $ticket->service_id)
            ->where('queue_date', $ticket->queue_date);

        $current = (clone $base)->whereIn('status', [QueueStatus::Called->value, QueueStatus::Serving->value])
            ->orderByDesc('sequence_number')->first()
            ?? (clone $base)->where('status', QueueStatus::Completed->value)->orderByDesc('sequence_number')->first();

        $ahead = $ticket->status === QueueStatus::Waiting
            ? (clone $base)->where('status', QueueStatus::Waiting->value)->where('sequence_number', '<', $ticket->sequence_number)->count()
            : 0;

        $avg = $this->averageServiceMinutes($ticket->service);
        $total = (clone $base)->where('sequence_number', '<=', $ticket->sequence_number)->count();
        $done = (clone $base)->where('sequence_number', '<=', $ticket->sequence_number)
            ->whereIn('status', [QueueStatus::Completed->value, QueueStatus::Skipped->value, QueueStatus::Cancelled->value])->count();

        return [
            'ticket' => $ticket->toApi(),
            'current_number' => $current?->display_number,
            'your_number' => $ticket->display_number,
            'customers_ahead' => $ahead,
            'estimated_wait_minutes' => (int) ceil($ahead * $avg),
            'progress_percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
            'status' => $ticket->status->value,
            'arrived' => $ticket->arrived_at !== null,
            'must_check_in_before' => ($ticket->arrived_at === null && $ticket->passed_at !== null)
                ? $ticket->passed_at->copy()->addMinutes($this->graceMinutes($ticket->branch))->toIso8601String() : null,
            'server_time' => now()->toIso8601String(),
        ];
    }

    public function stats(Branch $branch, ?Service $service = null): array
    {
        $date = now($branch->timezone)->toDateString();
        $q = QueueTicket::where('branch_id', $branch->id)->where('queue_date', $date);
        if ($service) {
            $q->where('service_id', $service->id);
        }
        $counts = (clone $q)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $waits = (clone $q)->whereNotNull('called_at')->get(['created_at', 'called_at'])
            ->map(fn ($t) => $t->created_at->diffInSeconds($t->called_at) / 60);

        return [
            'date' => $date,
            'by_status' => collect(QueueStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($counts[$s->value] ?? 0)]),
            'total' => (int) $counts->sum(),
            'average_wait_minutes' => $waits->isEmpty() ? 0 : round($waits->avg(), 1),
        ];
    }

    // ---------------------------------------------------------------- internals

    private function transition(User $actor, QueueTicket $ticket, QueueStatus $to, array $attrs = [], array $meta = [], bool $staffOnly = true): QueueTicket
    {
        $result = DB::transaction(function () use ($actor, $ticket, $to, $attrs, $meta, $staffOnly) {
            $t = $this->lock($ticket);
            if ($staffOnly) {
                $this->assertCanOperate($actor, $t->branch);
            } elseif ((int) $t->customer_id !== (int) $actor->id) {
                $this->assertCanOperate($actor, $t->branch);
            }
            if (! $t->status->canTransitionTo($to)) {
                throw new ApiException("Antrian berstatus {$t->status->value} tidak dapat diubah menjadi {$to->value}.", 409);
            }
            $from = $t->status;
            $t->update(array_merge($attrs, ['status' => $to]));
            $this->logEvent($t, $from, $to, $actor, $meta);

            return $t;
        });

        event(new TicketUpdated($result));

        return $result;
    }

    private function lock(QueueTicket $ticket): QueueTicket
    {
        return QueueTicket::with('branch')->whereKey($ticket->id)->lockForUpdate()->firstOrFail();
    }

    private function assertCanOperate(User $actor, Branch $branch): void
    {
        if (! $actor->canOperateBranch($branch)) {
            throw new ApiException('Anda tidak berwenang mengelola antrian cabang ini.', 403);
        }
    }

    private function assertAvailable(Branch $branch, Service $service): void
    {
        $pivot = $branch->services()->where('services.id', $service->id)->first()?->pivot;
        if ($branch->status !== 'active' || ! $service->is_active || ! $pivot || ! $pivot->is_active) {
            throw new ApiException('Layanan tidak tersedia di cabang ini.', 422);
        }
        if ((int) $branch->business_id !== (int) $service->business_id) {
            throw new ApiException('Layanan tidak tersedia di cabang ini.', 422);
        }
    }

    private function dailyLimit(Branch $branch, Service $service): ?int
    {
        $pivot = $branch->services()->where('services.id', $service->id)->first()?->pivot;

        return $pivot?->daily_limit ?? $service->max_daily_tickets;
    }

    private function averageServiceMinutes(Service $service): float
    {
        $minutes = QueueTicket::where('service_id', $service->id)
            ->where('status', QueueStatus::Completed->value)
            ->whereNotNull('serving_at')->whereNotNull('completed_at')
            ->orderByDesc('id')->limit(20)->get(['serving_at', 'completed_at'])
            ->map(fn ($t) => $t->serving_at->diffInSeconds($t->completed_at) / 60)
            ->filter(fn ($m) => $m > 0);

        return $minutes->isEmpty() ? (float) $service->duration_minutes : (float) $minutes->avg();
    }

    private function logEvent(QueueTicket $t, ?QueueStatus $from, QueueStatus $to, ?User $actor, array $meta = []): void
    {
        QueueTicketEvent::create([
            'ticket_id' => $t->id,
            'actor_id' => $actor?->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'meta' => $meta ?: null,
        ]);
    }

    private function afterChange(QueueTicket $t, string $type, string $title, string $body): void
    {
        $this->notifications->send($t->customer_id, $type, $title, $body, ['ticket_id' => $t->id]);
        event(new TicketUpdated($t));
    }

    /** Beri tahu pelanggan yang sebentar lagi dipanggil (posisi 1 dan 3). */
    private function notifyUpcoming(QueueTicket $called): void
    {
        $next = QueueTicket::where('branch_id', $called->branch_id)
            ->where('service_id', $called->service_id)
            ->where('queue_date', $called->queue_date)
            ->where('status', QueueStatus::Waiting->value)
            ->orderBy('sequence_number')->limit(3)->get();

        foreach ($next as $i => $t) {
            $arrived = $t->arrived_at !== null;
            if ($i === 0) {
                $this->notifications->send($t->customer_id, 'queue_next', 'Giliran Anda berikutnya',
                    $arrived ? 'Bersiaplah, Anda akan segera dipanggil.' : 'Segera menuju klinik dan check-in.', ['ticket_id' => $t->id]);
            } elseif ($i === 2) {
                $this->notifications->send($t->customer_id, 'queue_approaching', $arrived ? 'Antrian Anda hampir tiba' : 'Segera berangkat ke klinik',
                    'Tersisa 2 antrian sebelum Anda.', ['ticket_id' => $t->id]);
            }
        }
    }
}
