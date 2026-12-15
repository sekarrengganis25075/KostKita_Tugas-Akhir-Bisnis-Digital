<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Payout;
use Illuminate\Http\Request;

class PayoutController extends Controller
{
    public function index(Request $request)
    {
        $mine = Payout::where('user_id', $request->user()->id);

        return view('owner.payouts', [
            'payouts' => (clone $mine)->with('booking.listing', 'booking.student')->orderByDesc('due_date')->paginate(10),
            'totals'  => [
                'upcoming' => (int) (clone $mine)->upcoming()->sum('amount'),
                'due'      => (int) (clone $mine)->due()->sum('amount'),
                'paid'     => (int) (clone $mine)->where('status', 'paid')->sum('amount'),
            ],
        ]);
    }
}
