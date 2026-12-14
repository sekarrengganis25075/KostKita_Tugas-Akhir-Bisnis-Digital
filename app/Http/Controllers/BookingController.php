<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Listing;
use App\Models\Report;
use App\Services\BookingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Alur booking sisi mahasiswa (role: student). */
class BookingController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function index(Request $request)
    {
        $this->bookings->expireStale();

        return view('bookings.index', [
            'bookings' => $request->user()->bookings()->with('listing.photos')->latest()->get(),
        ]);
    }

    public function create(Request $request, Listing $listing)
    {
        abort_unless($listing->status === 'active', 404);

        $active = Booking::where('user_id', $request->user()->id)->where('listing_id', $listing->id)
            ->whereIn('status', ['pending_payment', 'paid', 'confirmed'])->first();

        if ($active) {
            return redirect()->route('bookings.show', $active)->with('error', 'Kamu sudah punya booking aktif di kost ini.');
        }

        $listing->load('photos');

        return view('bookings.create', [
            'listing' => $listing,
            'quote'   => $this->bookings->quote($listing->price),
        ]);
    }

    public function store(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'active', 404);

        $data = $request->validate([
            'check_in'        => ['required', 'date', 'after_or_equal:today', 'before_or_equal:' . now()->addMonths(6)->toDateString()],
            'duration_months' => ['required', 'integer', 'between:1,12'],
            'payment_method'  => ['required', 'in:' . implode(',', array_keys(config('kostkita.payment_methods')))],
            'notes'           => ['nullable', 'string', 'max:500'],
            'agree'           => ['accepted'],
        ], [
            'check_in.after_or_equal'  => 'Tanggal masuk tidak boleh di masa lalu.',
            'check_in.before_or_equal' => 'Tanggal masuk maksimal 6 bulan dari sekarang.',
            'agree.accepted'           => 'Centang persetujuan kebijakan pembatalan & refund sebelum melanjutkan.',
        ]);

        try {
            $booking = $this->bookings->create($request->user(), $listing, $data);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Booking dibuat! Selesaikan pembayaran sebelum ' . $booking->expires_at->translatedFormat('d M Y, H:i') . '.');
    }

    public function show(Request $request, Booking $booking)
    {
        $this->authorizeBooking($request, $booking);
        $this->bookings->expireStale();

        $booking->refresh()->load('listing.photos', 'listing.owner');

        return view('bookings.show', [
            'booking'   => $booking,
            'hasReport' => Report::where('booking_id', $booking->id)->exists(),
            'reasons'   => Report::REASONS,
        ]);
    }

    /** Simulasi webhook sukses dari payment gateway (mode sandbox). */
    public function pay(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($request, $booking);

        if ($this->bookings->markPaid($booking)) {
            return back()->with('success', 'Pembayaran berhasil (simulasi sandbox). Pemilik akan segera mengonfirmasi bookingmu.');
        }

        return back()->with('error', 'Pembayaran tidak dapat diproses. Booking mungkin sudah dibayar atau kedaluwarsa.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($request, $booking);

        try {
            $this->bookings->cancel($booking);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $booking->refresh();
        $msg = $booking->refund_amount
            ? 'Booking dibatalkan. Refund ' . \App\Support\Format::rupiah($booking->refund_amount) . ' diproses ke metode pembayaran asal.'
            : 'Booking dibatalkan.';

        return back()->with('success', $msg);
    }

    /** Komplain kamar tidak sesuai deskripsi (Tabel 3.5 proposal) -> masuk antrean admin. */
    public function complain(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($request, $booking);

        abort_unless(in_array($booking->status, ['paid', 'confirmed'], true), 403, 'Komplain hanya untuk booking yang sudah dibayar.');

        $data = $request->validate([
            'reason' => ['required', 'in:' . implode(',', array_keys(Report::REASONS))],
            'detail' => ['required', 'string', 'min:15', 'max:1000'],
        ]);

        if (Report::where('booking_id', $booking->id)->where('status', 'open')->exists()) {
            return back()->with('error', 'Komplain untuk booking ini sedang diproses admin.');
        }

        Report::create($data + [
            'user_id'    => $request->user()->id,
            'listing_id' => $booking->listing_id,
            'booking_id' => $booking->id,
        ]);

        return back()->with('success', 'Komplain terkirim. Admin akan merespons maksimal 1×24 jam.');
    }

    private function authorizeBooking(Request $request, Booking $booking): void
    {
        abort_unless($booking->user_id === $request->user()->id, 404);
    }
}
