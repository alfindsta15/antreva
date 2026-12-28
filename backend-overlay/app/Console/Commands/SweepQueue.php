<?php

namespace App\Console\Commands;

use App\Services\QueueService;
use Illuminate\Console\Command;

class SweepQueue extends Command
{
    protected $signature = 'queue:sweep';

    protected $description = 'Batalkan tiket kedaluwarsa dan tiket terlewati yang tidak check-in';

    public function handle(QueueService $queues): int
    {
        $this->info('Dibatalkan: '.$queues->sweep());

        return self::SUCCESS;
    }
}
