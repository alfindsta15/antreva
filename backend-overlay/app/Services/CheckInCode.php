<?php

namespace App\Services;

use App\Models\Branch;

/** Kode kehadiran harian 4 digit per cabang: diturunkan dari APP_KEY, tidak disimpan. */
class CheckInCode
{
    public static function forBranch(Branch $branch, ?string $date = null): string
    {
        $date ??= now($branch->timezone)->toDateString();
        $hex = substr(hash_hmac('sha256', $branch->id.'|'.$date, (string) config('app.key')), 0, 8);

        return (string) (hexdec($hex) % 9000 + 1000);
    }
}
