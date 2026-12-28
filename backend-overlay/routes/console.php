<?php

use Illuminate\Support\Facades\Schedule;

// Jalankan scheduler: `php artisan schedule:work` (dev) atau cron `* * * * * php artisan schedule:run`.
Schedule::command('queue:sweep')->everyMinute();
