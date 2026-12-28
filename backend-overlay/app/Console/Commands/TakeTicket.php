<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\Service;
use App\Models\User;
use App\Services\QueueService;
use Illuminate\Console\Command;

/** Alat dev/test: mengambil tiket sebagai pelanggan tertentu (dipakai uji konkurensi lintas proses). */
class TakeTicket extends Command
{
    protected $signature = 'antreva:take-ticket {customer} {branch} {service}';

    protected $description = 'Ambil tiket antrian (alat uji konkurensi)';

    public function handle(QueueService $queues): int
    {
        try {
            $t = $queues->issue(User::findOrFail($this->argument('customer')), Branch::findOrFail($this->argument('branch')), Service::findOrFail($this->argument('service')));
            $this->line(json_encode(['ok' => true, 'sequence' => $t->sequence_number, 'display' => $t->display_number]));

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->line(json_encode(['ok' => false, 'error' => $e->getMessage()]));

            return self::FAILURE;
        }
    }
}
