<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Listing;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** Hanya penghuni (booking dikonfirmasi) yang bisa mengulas; satu ulasan per kost, bisa diubah. */
    public function store(Request $request, Listing $listing): RedirectResponse
    {
        $user = $request->user();

        $booking = Booking::where('user_id', $user->id)->where('listing_id', $listing->id)
            ->where('status', 'confirmed')->latest()->first();

        if (! $booking) {
            return back()->with('error', 'Ulasan hanya bisa diberikan oleh penghuni dengan booking terkonfirmasi.');
        }

        $data = $request->validate([
            'rating'  => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'comment.min' => 'Ulasan minimal 10 karakter supaya bermanfaat bagi mahasiswa lain.',
        ]);

        Review::updateOrCreate(
            ['listing_id' => $listing->id, 'user_id' => $user->id],
            $data + ['booking_id' => $booking->id]
        );

        return back()->with('success', 'Terima kasih! Ulasanmu sudah tersimpan.');
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        abort_unless($review->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
        $review->delete();

        return back()->with('success', 'Ulasan dihapus.');
    }
}
