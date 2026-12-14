<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ListingStat;
use App\Services\BookingService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, BookingService $bookings)
    {
        $bookings->expireStale();

        $user = $request->user();
        $listings = $user->listings()->with('photos')->withCount('bookings')->latest()->get();
        $ids = $listings->pluck('id');

        // Statistik 14 hari terakhir (fitur paket Premium ke atas)
        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
        $rows = ListingStat::whereIn('listing_id', $ids)
            ->where('date', '>=', $days->first())->get()
            ->groupBy(fn ($s) => $s->date->toDateString());

        $series = $days->map(fn ($d) => [
            'date'   => $d,
            'views'  => (int) ($rows[$d] ?? collect())->sum('views'),
            'clicks' => (int) ($rows[$d] ?? collect())->sum('contact_clicks'),
        ]);

        $bookingQuery = Booking::whereIn('listing_id', $ids);

        return view('owner.dashboard', [
            'listings'     => $listings,
            'series'       => $series,
            'canSeeStats'  => $user->planConfig()['stats'],
            'totals'       => [
                'listings' => $listings->count(),
                'active'   => $listings->where('status', 'active')->count(),
                'views'    => $series->sum('views'),
                'clicks'   => $series->sum('clicks'),
                'waiting'  => (clone $bookingQuery)->where('status', 'paid')->count(),
                'rooms'    => $listings->sum('available_rooms'),
            ],
            'recent'       => (clone $bookingQuery)->with('listing', 'student')->latest()->take(5)->get(),
            'limit'        => $user->planConfig()['max_listings'],
        ]);
    }
}
