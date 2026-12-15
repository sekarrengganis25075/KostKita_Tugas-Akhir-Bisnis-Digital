<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payout;
use App\Services\BookingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PayoutController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), ['due', 'upcoming', 'paid', 'cancelled'], true) ? $request->query('tab') : 'due';

        $query = Payout::with('owner', 'booking.listing');
        match ($tab) {
            'due'       => $query->due()->orderBy('due_date'),
            'upcoming'  => $query->upcoming()->orderBy('due_date'),
            'paid'      => $query->where('status', 'paid')->latest('paid_at'),
            'cancelled' => $query->where('status', 'cancelled')->latest(),
        };

        return view('admin.payouts', [
            'payouts' => $query->paginate(10)->withQueryString(),
            'tab'     => $tab,
            'counts'  => [
                'due'      => Payout::due()->count(),
                'upcoming' => Payout::upcoming()->count(),
                'paid'     => Payout::where('status', 'paid')->count(),
                'cancelled' => Payout::where('status', 'cancelled')->count(),
            ],
            'dueTotal' => (int) Payout::due()->sum('amount'),
        ]);
    }

    public function pay(Request $request, Payout $payout): RedirectResponse
    {
        $data = $request->validate(['reference' => ['nullable', 'string', 'max:60']]);

        try {
            $this->bookings->markPayoutPaid($payout, $data['reference'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pencairan ditandai selesai dan pemilik sudah diberi tahu.');
    }
}
