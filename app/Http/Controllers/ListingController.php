<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Campus;
use App\Models\Facility;
use App\Models\Listing;
use App\Models\ListingStat;
use App\Services\ListingSearch;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    public function index(Request $request, ListingSearch $search)
    {
        $request->validate([
            'min_price'    => ['nullable', 'integer', 'min:0'],
            'max_price'    => ['nullable', 'integer', 'min:0'],
            'max_distance' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'campus_id'    => ['nullable', 'exists:campuses,id'],
            'type'         => ['nullable', 'in:putra,putri,campur'],
            'sort'         => ['nullable', 'in:' . implode(',', array_keys(ListingSearch::SORTS))],
            'f'            => ['nullable', 'array'],
            'f.*'          => ['string'],
        ]);

        $filters = $request->query();

        // Prefill kampus dari profil mahasiswa bila belum memilih
        if (! array_key_exists('campus_id', $filters) && $request->user()?->campus_id) {
            $filters['campus_id'] = $request->user()->campus_id;
        }
        // Rentang harga terbalik -> tukar otomatis
        if (! empty($filters['min_price']) && ! empty($filters['max_price']) && (int) $filters['min_price'] > (int) $filters['max_price']) {
            [$filters['min_price'], $filters['max_price']] = [$filters['max_price'], $filters['min_price']];
        }

        $listings = $search->paginate($filters, $request);

        return view('listings.index', [
            'listings'   => $listings,
            'filters'    => $filters,
            'campuses'   => Campus::orderBy('name')->get(),
            'facilities' => Facility::orderBy('name')->get(),
            'sorts'      => ListingSearch::SORTS,
            'campus'     => ! empty($filters['campus_id']) ? Campus::find($filters['campus_id']) : null,
        ]);
    }

    public function show(Request $request, Listing $listing)
    {
        $user = $request->user();
        $isManager = $user && ($user->isAdmin() || $user->id === $listing->user_id);

        // Listing yang belum aktif hanya bisa dilihat pemiliknya dan admin (pratinjau)
        abort_unless(($listing->status === 'active' && $listing->available_rooms > 0) || $isManager, 404);

        $listing->load(['photos', 'facilities', 'owner', 'campus']);

        // Hitung kunjungan (sekali per sesi per hari, bukan dari pemilik/admin)
        if ($listing->status === 'active' && ! $isManager) {
            $key = 'viewed.' . $listing->id . '.' . now()->toDateString();
            if (! $request->session()->has($key)) {
                ListingStat::bump($listing, 'views');
                $request->session()->put($key, true);
            }
        }

        $reviews = $listing->reviews()->with('author')->latest()->take(10)->get();
        $ratingCount = $listing->reviews()->count();
        $ratingAvg = $ratingCount ? round((float) $listing->reviews()->avg('rating'), 1) : null;
        $breakdown = $listing->reviews()->selectRaw('rating, count(*) as c')->groupBy('rating')->pluck('c', 'rating');

        // Jarak ke kampus-kampus terdekat (garis lurus)
        $nearby = Campus::all()
            ->map(fn ($c) => ['campus' => $c, 'km' => $listing->distanceTo($c)])
            ->filter(fn ($row) => $row['km'] <= 25)
            ->sortBy('km')->take(3)->values();

        $similar = Listing::visible()->with('photos')->where('id', '!=', $listing->id)
            ->where('city', $listing->city)->inRandomOrder()->take(3)->get();

        $isStudent = $user?->isStudent();
        $myBooking = $isStudent
            ? Booking::where('user_id', $user->id)->where('listing_id', $listing->id)->latest()->first()
            : null;
        $hasConfirmed = $isStudent && Booking::where('user_id', $user->id)
            ->where('listing_id', $listing->id)->where('status', 'confirmed')->exists();

        return view('listings.show', [
            'listing'      => $listing,
            'reviews'      => $reviews,
            'ratingCount'  => $ratingCount,
            'ratingAvg'    => $ratingAvg,
            'breakdown'    => $breakdown,
            'nearby'       => $nearby,
            'similar'      => $similar,
            'isFavorite'   => $isStudent && $user->favorites()->where('listings.id', $listing->id)->exists(),
            'inCompare'    => in_array($listing->id, $request->session()->get('compare', [])),
            'myBooking'    => $myBooking,
            'canReview'    => $hasConfirmed,
            'myReview'     => $isStudent ? $listing->reviews()->where('user_id', $user->id)->first() : null,
            'isManager'    => $isManager,
        ]);
    }

    /** Catat klik "Hubungi" lalu arahkan ke WhatsApp pemilik. Hanya untuk pengguna yang sudah masuk. */
    /** WhatsApp pemilik hanya dibuka setelah pemilik mengonfirmasi booking mahasiswa. */
    public function contact(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'active' || $listing->user_id === auth()->id(), 404);

        $booking = Booking::where('code', (string) $request->query('booking'))
            ->where('user_id', auth()->id())
            ->where('listing_id', $listing->id)
            ->where('status', 'confirmed')
            ->first();

        if (! $booking) {
            return back()->with('error', 'Kontak WhatsApp pemilik baru tersedia setelah pemilik mengonfirmasi booking kamu.');
        }

        $number = Format::waNumber($listing->owner->phone);

        if ($number === '') {
            return back()->with('error', 'Pemilik belum mencantumkan nomor WhatsApp.');
        }

        ListingStat::bump($listing, 'contact_clicks');

        return redirect()->away('https://wa.me/' . $number . '?text=' . rawurlencode($this->waText($booking, $listing)));
    }

    /** Pesan WhatsApp berisi kode booking agar pemilik mudah mencocokkan. */
    private function waText(Booking $booking, Listing $listing): string
    {
        return 'Halo, saya ' . auth()->user()->name . ", booking {$booking->code} di {$listing->name} "
            . '(check-in ' . $booking->check_in->translatedFormat('d M Y') . '). Boleh saya konfirmasi detail kedatangan?';
    }
}
