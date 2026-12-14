<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $listings = $request->user()->favorites()
            ->with(['photos', 'facilities', 'owner'])
            ->withAvg('reviews', 'rating')->withCount('reviews')
            ->where('listings.status', 'active')->where('listings.available_rooms', '>', 0)   // kost penuh otomatis disembunyikan
            ->latest('favorites.created_at')->get();

        return view('favorites.index', ['listings' => $listings]);
    }

    public function toggle(Request $request, Listing $listing): RedirectResponse
    {
        $user = $request->user();
        $exists = $user->favorites()->where('listings.id', $listing->id)->exists();

        if ($exists) {
            $user->favorites()->detach($listing->id);

            return back()->with('success', 'Dihapus dari favorit.');
        }

        abort_unless($listing->status === 'active', 404);
        $user->favorites()->attach($listing->id);

        return back()->with('success', 'Disimpan ke favorit. Kamu akan dikabari jika kamar kosong kembali.');
    }
}
