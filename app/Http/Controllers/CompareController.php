<?php

namespace App\Http\Controllers;

use App\Models\Campus;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Perbandingan hingga 3 kost; daftar pilihan disimpan di session (tanpa perlu login). */
class CompareController extends Controller
{
    public function index(Request $request)
    {
        $ids = array_values($request->session()->get('compare', []));

        $listings = Listing::visible()
            ->with(['photos', 'facilities', 'owner', 'campus'])
            ->withAvg('reviews', 'rating')->withCount('reviews')
            ->whereIn('id', $ids)->get()
            ->sortBy(fn ($l) => array_search($l->id, $ids))->values();

        // Bersihkan id yang sudah tidak aktif
        $request->session()->put('compare', $listings->pluck('id')->all());

        $campusId = $request->query('campus_id', $request->user()?->campus_id);
        $campus = $campusId ? Campus::find($campusId) : null;

        foreach ($listings as $l) {
            $l->setAttribute('distance_km', $l->distanceTo($campus));
        }

        $allFacilities = $listings->flatMap->facilities->unique('id')->sortBy('name')->values();

        $cheapest = $listings->count() > 1 ? $listings->min('price') : null;
        $nearest = $campus && $listings->count() > 1 ? $listings->min('distance_km') : null;

        return view('compare.index', [
            'listings'      => $listings,
            'campuses'      => Campus::orderBy('name')->get(),
            'campus'        => $campus,
            'allFacilities' => $allFacilities,
            'cheapest'      => $cheapest,
            'nearest'       => $nearest,
        ]);
    }

    public function toggle(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'active', 404);

        $ids = $request->session()->get('compare', []);

        if (in_array($listing->id, $ids)) {
            $ids = array_values(array_diff($ids, [$listing->id]));
            $request->session()->put('compare', $ids);

            return back()->with('success', 'Dihapus dari perbandingan.');
        }

        $max = (int) config('kostkita.max_compare');
        if (count($ids) >= $max) {
            return back()->with('error', "Maksimal $max kost untuk dibandingkan. Hapus salah satu dulu ya.");
        }

        $ids[] = $listing->id;
        $request->session()->put('compare', $ids);

        return back()->with('success', 'Ditambahkan ke perbandingan (' . count($ids) . "/$max).");
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget('compare');

        return redirect()->route('listings.index')->with('success', 'Daftar perbandingan dikosongkan.');
    }
}
