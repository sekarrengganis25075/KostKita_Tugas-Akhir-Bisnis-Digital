<?php

use Illuminate\Support\Facades\Schedule;

// Jalankan scheduler dengan: php artisan schedule:work  (lokal) atau cron `* * * * * php artisan schedule:run` (server)
Schedule::command('kostkita:expire-bookings')->everyFiveMinutes();
