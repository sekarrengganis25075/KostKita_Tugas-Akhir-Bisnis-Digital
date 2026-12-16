<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'kostkita:expire-bookings';

    protected $description = 'Kedaluwarsakan booking belum dibayar (lewat 15 menit) dan refund otomatis booking yang tidak direspons pemilik.';

    public function handle(BookingService $bookings): int
    {
        $r = $bookings->expireStale();
        $this->info("Kedaluwarsa: {$r['expired']}, ditolak otomatis + refund: {$r['auto_rejected']}");

        return self::SUCCESS;
    }
}
