<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\Payout;
use App\Models\Report;
use App\Models\Subscription;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
        $byDay = Booking::where('created_at', '>=', now()->subDays(13)->startOfDay())->get()
            ->groupBy(fn ($b) => $b->created_at->toDateString());

        $paidStatuses = ['paid', 'confirmed'];

        return view('admin.dashboard', [
            'users' => [
                'student' => User::where('role', 'student')->count(),
                'owner'   => User::where('role', 'owner')->count(),
            ],
            'listings' => [
                'active'  => Listing::where('status', 'active')->count(),
                'pending' => Listing::where('status', 'pending')->count(),
                'total'   => Listing::count(),
            ],
            'bookings' => [
                'total' => Booking::count(),
                'gmv'   => (int) Booking::whereIn('status', $paidStatuses)->sum('total_amount'),
            ],
            'revenue' => [
                'subscriptions' => (int) Subscription::sum('amount'),
                'commission'    => (int) Booking::where('status', 'confirmed')->sum('commission_amount'),
            ],
            'openReports' => Report::where('status', 'open')->count(),
            'overdueReports' => Report::where('status', 'open')->where('created_at', '<', now()->subHours((int) config('kostkita.report_response_hours')))->count(),
            'duePayouts'  => ['count' => Payout::due()->count(), 'amount' => (int) Payout::due()->sum('amount')],
            'series'      => $days->map(fn ($d) => ['date' => $d, 'count' => ($byDay[$d] ?? collect())->count()]),
            'queue'       => Listing::with('owner', 'photos')->where('status', 'pending')->oldest()->take(5)->get(),
        ]);
    }
}
