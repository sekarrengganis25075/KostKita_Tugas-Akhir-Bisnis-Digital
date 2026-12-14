<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Langganan paket pemilik. Pembayaran disimulasikan (sandbox). */
class PlanController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('owner.plans', [
            'plans'   => config('kostkita.plans'),
            'current' => $user->active_plan,
            'expires' => $user->plan_expires_at,
            'history' => $user->subscriptions()->latest()->take(10)->get(),
        ]);
    }

    public function subscribe(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'plan'           => ['required', 'in:premium,verified_plus'],
            'payment_method' => ['required', 'in:' . implode(',', array_keys(config('kostkita.payment_methods')))],
        ]);

        $user = $request->user();
        $plan = config('kostkita.plans.' . $data['plan']);

        // Perpanjang dari tanggal berakhir jika masih aktif di paket yang sama
        $start = ($user->active_plan === $data['plan'] && $user->plan_expires_at) ? $user->plan_expires_at : now();
        $end = $start->copy()->addDays(30);

        Subscription::create([
            'user_id'        => $user->id,
            'plan'           => $data['plan'],
            'amount'         => $plan['price'],
            'payment_method' => $data['payment_method'],
            'starts_at'      => $start,
            'ends_at'        => $end,
        ]);

        $user->update(['plan' => $data['plan'], 'plan_expires_at' => $end]);

        return redirect()->route('owner.plans')
            ->with('success', "Paket {$plan['label']} aktif sampai " . $end->translatedFormat('d M Y') . ' (pembayaran simulasi sandbox).');
    }
}
