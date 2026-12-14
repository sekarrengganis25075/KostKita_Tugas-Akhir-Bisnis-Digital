<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Tombol "Laporkan listing" (pencegahan fraud, Tabel 3.4 proposal). */
class ReportController extends Controller
{
    public function store(Request $request, Listing $listing): RedirectResponse
    {
        abort_if($listing->user_id === $request->user()->id, 403, 'Kamu tidak bisa melaporkan listing milikmu sendiri.');

        $data = $request->validate([
            'reason' => ['required', 'in:' . implode(',', array_keys(Report::REASONS))],
            'detail' => ['required', 'string', 'min:15', 'max:1000'],
        ], [
            'detail.min' => 'Jelaskan lebih detail (minimal 15 karakter) agar admin bisa menindaklanjuti.',
        ]);

        $exists = Report::where('user_id', $request->user()->id)
            ->where('listing_id', $listing->id)->where('status', 'open')->exists();

        if ($exists) {
            return back()->with('error', 'Laporanmu untuk listing ini masih diproses admin.');
        }

        Report::create($data + ['user_id' => $request->user()->id, 'listing_id' => $listing->id]);

        return back()->with('success', 'Laporan terkirim. Terima kasih sudah membantu menjaga KostKita tetap terpercaya.');
    }
}
