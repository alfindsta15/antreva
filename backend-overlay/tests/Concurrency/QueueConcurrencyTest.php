<?php

namespace Tests\Concurrency;

use App\Enums\RoleName;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\CreatesFixtures;
use Tests\TestCase;

/**
 * Menjalankan N proses PHP terpisah yang mengambil tiket bersamaan.
 * Wajib PostgreSQL (SQLite in-memory tidak bisa dibagi antar proses):
 *   DB_CONNECTION=pgsql DB_DATABASE=antreva_test php artisan test --testsuite=Concurrency
 */
class QueueConcurrencyTest extends TestCase
{
    use CreatesFixtures, DatabaseMigrations;

    public function test_parallel_ticket_requests_get_unique_gapless_numbers(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Uji konkurensi memerlukan PostgreSQL.');
        }

        $w = $this->makeQueueWorld();
        $n = 20;
        $customers = collect(range(1, $n))->map(fn () => $this->makeUser(RoleName::Customer));

        $cfg = config('database.connections.pgsql');
        $env = [
            'APP_ENV' => 'testing', 'DB_CONNECTION' => 'pgsql', 'DB_HOST' => $cfg['host'], 'DB_PORT' => $cfg['port'],
            'DB_DATABASE' => $cfg['database'], 'DB_USERNAME' => $cfg['username'], 'DB_PASSWORD' => $cfg['password'],
        ];

        $procs = $customers->map(function ($c) use ($w, $env) {
            $p = new Process([PHP_BINARY, 'artisan', 'antreva:take-ticket', $c->id, $w['branch']->id, $w['service']->id], base_path(), $env);
            $p->start();

            return $p;
        });
        $procs->each->wait();

        $results = $procs->map(fn ($p) => json_decode(trim($p->getOutput()), true));
        $this->assertTrue($results->every(fn ($r) => $r['ok'] ?? false), 'Semua permintaan harus sukses: '.json_encode($results));

        $seq = $results->pluck('sequence')->sort()->values()->all();
        $this->assertSame(range(1, $n), $seq, 'Nomor harus unik dan tanpa celah.');
        $this->assertSame($n, DB::table('queue_tickets')->distinct()->count('sequence_number'));
    }
}
