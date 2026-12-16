<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function index(Request $request)
    {
        $this->bookings->expireStale();

        $status = $request->query('status');

        $query = Booking::with('listing', 'student')
            ->whereIn('listing_id', $request->user()->listings()->pluck('id'))
            ->latest();

        if ($status && array_key_exists($status, Booking::STATUS_LABELS)) {
            $query->where('status', $status);
        }

        return view('owner.bookings', [
            'bookings' => $query->paginate(12)->withQueryString(),
            'status'   => $status,
            'labels'   => Booking::STATUS_LABELS,
        ]);
    }

    public function confirm(Request $request, Booking $booking): RedirectResponse
    {
        $this->own($request, $booking);
        $data = $request->validate(['owner_note' => ['nullable', 'string', 'max:300']]);

        try {
            $this->bookings->confirm($booking, $data['owner_note'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Booking {$booking->code} dikonfirmasi. Stok kamar otomatis berkurang 1.");
    }

    public function checkIn(Request $request, Booking $booking): RedirectResponse
    {
        $this->own($request, $booking);
        $data = $request->validate(['code' => ['required', 'string', 'max:30']], ['code.required' => 'Masukkan kode e-voucher dari mahasiswa.']);

        try {
            $this->bookings->checkIn($booking, $data['code']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Check-in {$booking->code} terverifikasi.");
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        $this->own($request, $booking);
        $data = $request->validate(['owner_note' => ['required', 'string', 'min:5', 'max:300']], [
            'owner_note.required' => 'Tuliskan alasan penolakan agar mahasiswa paham.',
        ]);

        try {
            $this->bookings->reject($booking, $data['owner_note']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Booking {$booking->code} ditolak. Dana dikembalikan 100% ke mahasiswa.");
    }

    private function own(Request $request, Booking $booking): void
    {
        abort_unless($booking->listing->user_id === $request->user()->id, 404);
    }
}
