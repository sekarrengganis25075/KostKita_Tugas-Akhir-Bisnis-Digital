<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payout;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\GeneralNotice;
use App\Support\Format;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seluruh alur booking: buat -> bayar -> konfirmasi/tolak -> batal/refund -> kedaluwarsa.
 * Pembayaran memakai gateway SANDBOX (simulasi). Titik integrasi gateway sungguhan: markPaid().
 */
class BookingService
{
    public function quote(int $monthlyPrice): array
    {
        $dp = (int) round($monthlyPrice * config('kostkita.dp_percent') / 100);
        $fee = (int) config('kostkita.service_fee');

        return [
            'dp'         => $dp,
            'fee'        => $fee,
            'total'      => $dp + $fee,
            'commission' => (int) round($monthlyPrice * config('kostkita.commission_percent') / 100),
        ];
    }

    public function create(User $student, Listing $listing, array $data): Booking
    {
        if ($listing->status !== 'active' || $listing->available_rooms <= 0) {
            throw new DomainException('Maaf, kamar di kost ini sedang penuh.');
        }

        $already = Booking::where('user_id', $student->id)
            ->where('listing_id', $listing->id)
            ->whereIn('status', ['pending_payment', 'paid', 'confirmed'])
            ->exists();

        if ($already) {
            throw new DomainException('Kamu sudah punya booking aktif di kost ini.');
        }

        $q = $this->quote($listing->price);

        return Booking::create([
            'code'              => $this->generateCode(),
            'user_id'           => $student->id,
            'listing_id'        => $listing->id,
            'check_in'          => $data['check_in'],
            'duration_months'   => (int) $data['duration_months'],
            'monthly_price'     => $listing->price,
            'dp_amount'         => $q['dp'],
            'service_fee'       => $q['fee'],
            'total_amount'      => $q['total'],
            'commission_amount' => $q['commission'],
            'payment_method'    => $data['payment_method'],
            'payment_ref'       => $this->makePaymentRef($data['payment_method']),
            'status'            => 'pending_payment',
            'notes'             => $data['notes'] ?? null,
            'expires_at'        => now()->addMinutes((int) config('kostkita.payment_expiry_minutes')),
        ]);
    }

    /** Dipanggil oleh webhook gateway (atau tombol simulasi). Idempoten: aman dipanggil berulang. */
    public function markPaid(Booking $booking, ?string $reference = null): bool
    {
        return DB::transaction(function () use ($booking, $reference) {
            $b = Booking::whereKey($booking->id)->lockForUpdate()->first();

            if (! $b || $b->status !== 'pending_payment') {
                return false;
            }
            if ($b->expires_at && $b->expires_at->isPast()) {
                $b->update(['status' => 'expired']);

                return false;
            }

            $b->update(['status' => 'paid', 'paid_at' => now(), 'payment_ref' => $reference ?: $b->payment_ref]);
            $b->load('listing.owner', 'student');

            $b->listing->owner->notify(new GeneralNotice(
                'Booking baru dibayar',
                "{$b->student->name} membayar DP untuk {$b->listing->name} (masuk {$b->check_in->translatedFormat('d M Y')}). Konfirmasi dalam " . config('kostkita.owner_response_hours') . ' jam.',
                route('owner.bookings.index'),
                'sky'
            ));

            $booking->refresh();

            return true;
        });
    }

    /** Pemilik memverifikasi e-voucher saat mahasiswa tiba. */
    public function checkIn(Booking $booking, string $code): void
    {
        if ($booking->status !== 'confirmed') {
            throw new DomainException('Hanya booking yang sudah dikonfirmasi yang bisa check-in.');
        }
        if ($booking->checked_in_at) {
            throw new DomainException('Booking ini sudah check-in.');
        }
        if (strtoupper(trim($code)) !== strtoupper($booking->code)) {
            throw new DomainException('Kode e-voucher tidak cocok. Minta mahasiswa menunjukkan kode di halaman booking-nya.');
        }
        if ($booking->check_in->isFuture() && ! $booking->check_in->isToday()) {
            throw new DomainException('Check-in baru bisa diverifikasi mulai '.$booking->check_in->translatedFormat('d F Y').'.');
        }

        $booking->update(['checked_in_at' => now()]);

        $booking->student->notify(new GeneralNotice(
            'Check-in berhasil ✅',
            "Selamat datang di {$booking->listing->name}! Setelah menginap kamu bisa memberi ulasan.",
            route('bookings.show', $booking),
            'mint'
        ));
    }

    public function confirm(Booking $booking, ?string $note = null): void
    {
        if ($booking->status !== 'paid') {
            throw new DomainException('Hanya booking yang sudah dibayar yang bisa dikonfirmasi.');
        }

        $listing = $booking->listing;
        if ($listing->available_rooms <= 0) {
            throw new DomainException('Kamar sudah penuh. Perbarui ketersediaan kamar atau tolak booking ini.');
        }

        DB::transaction(function () use ($booking, $listing, $note) {
            $booking->update(['status' => 'confirmed', 'owner_note' => $note, 'responded_at' => now()]);
            $listing->decrement('available_rooms');
            $this->schedulePayout($booking);
        });

        $booking->student->notify(new GeneralNotice(
            'Booking dikonfirmasi 🎉',
            "{$listing->name} sudah mengonfirmasi bookingmu. E-voucher {$booking->code} siap dipakai saat check-in.",
            route('bookings.show', $booking),
            'mint'
        ));
    }

    public function reject(Booking $booking, ?string $note = null, bool $auto = false): void
    {
        if ($booking->status !== 'paid') {
            throw new DomainException('Hanya booking yang sudah dibayar yang bisa ditolak.');
        }

        $booking->update([
            'status'        => 'rejected',
            'owner_note'    => $note,
            'responded_at'  => now(),
            'refund_amount' => $booking->total_amount,      // refund 100% otomatis (Tabel 3.5)
            'refunded_at'   => now(),
        ]);

        $why = $auto ? 'Pemilik tidak merespons dalam ' . config('kostkita.owner_response_hours') . ' jam.' : 'Pemilik menolak booking.';
        $booking->student->notify(new GeneralNotice(
            'Booking ditolak, dana dikembalikan',
            "{$why} Refund " . Format::rupiah($booking->total_amount) . ' (100%) dikembalikan ke metode pembayaran asal.',
            route('bookings.show', $booking),
            'rose'
        ));

        if ($auto) {
            $booking->listing->owner->notify(new GeneralNotice(
                'Booking otomatis dibatalkan',
                "Booking {$booking->code} dibatalkan sistem karena tidak direspons. Listing kamu menerima peringatan.",
                route('owner.bookings.index'),
                'butter'
            ));
        }
    }

    public function cancel(Booking $booking): void
    {
        if (! $booking->isActive()) {
            throw new DomainException('Booking ini sudah tidak bisa dibatalkan.');
        }

        $wasPaid = in_array($booking->status, ['paid', 'confirmed'], true);
        $refund = null;

        if ($wasPaid) {
            $daysLeft = (int) floor(($booking->check_in->copy()->startOfDay()->timestamp - now()->startOfDay()->timestamp) / 86400);
            // >= 3 hari sebelum masuk: refund dikurangi biaya admin; < 3 hari: mengikuti kebijakan pemilik (tanpa refund)
            $refund = $daysLeft >= (int) config('kostkita.cancel_free_days')
                ? max(0, $booking->total_amount - (int) config('kostkita.cancel_admin_fee'))
                : 0;
        }

        DB::transaction(function () use ($booking, $refund) {
            if ($booking->status === 'confirmed') {
                $listing = $booking->listing;
                if ($listing->available_rooms < $listing->total_rooms) {
                    $listing->increment('available_rooms');
                }
            }

            $booking->update([
                'status'        => 'cancelled',
                'refund_amount' => $refund,
                'refunded_at'   => $refund ? now() : null,
            ]);

            // Dana yang belum dicairkan ke pemilik ikut dibatalkan.
            Payout::where('booking_id', $booking->id)->where('status', 'scheduled')->update(['status' => 'cancelled']);
        });

        if ($wasPaid) {
            $booking->listing->owner->notify(new GeneralNotice(
                'Booking dibatalkan mahasiswa',
                "Booking {$booking->code} untuk {$booking->listing->name} dibatalkan oleh penyewa.",
                route('owner.bookings.index'),
                'butter'
            ));
        }
    }

    /** Jadwalkan pencairan DP ke pemilik: H+1 setelah check-in, dikurangi komisi. Aman dipanggil berulang. */
    public function schedulePayout(Booking $booking): Payout
    {
        $booking->loadMissing('listing');

        return Payout::firstOrCreate(
            ['booking_id' => $booking->id],
            [
                'user_id'    => $booking->listing->user_id,
                'amount'     => max(0, (int) $booking->dp_amount - (int) $booking->commission_amount),
                'commission' => (int) $booking->commission_amount,
                'due_date'   => $booking->check_in->copy()->addDays((int) config('kostkita.payout_delay_days')),
                'status'     => 'scheduled',
            ]
        );
    }

    /** Admin menandai dana sudah ditransfer ke pemilik. Hanya boleh setelah tanggal H+1 tiba. */
    public function markPayoutPaid(Payout $payout, ?string $reference = null): void
    {
        if ($payout->status === 'paid') {
            throw new DomainException('Pencairan ini sudah ditandai selesai.');
        }
        if (! $payout->isDue()) {
            throw new DomainException($payout->status === 'cancelled'
                ? 'Pencairan ini dibatalkan karena booking dibatalkan.'
                : 'Belum waktunya dicairkan. Jadwal: ' . $payout->due_date->translatedFormat('d M Y') . '.');
        }

        $payout->update(['status' => 'paid', 'paid_at' => now(), 'reference' => $reference]);
        $payout->loadMissing('owner', 'booking.listing');

        $payout->owner->notify(new GeneralNotice(
            'Dana booking sudah dicairkan',
            Format::rupiah($payout->amount) . " untuk booking {$payout->booking->code} ({$payout->booking->listing->name}) sudah ditransfer.",
            route('owner.payouts.index'),
            'mint'
        ));
    }

    /** Dijalankan scheduler & saat halaman booking dibuka. */
    public function expireStale(): array
    {
        $expired = Booking::where('status', 'pending_payment')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);

        $auto = 0;
        $stale = Booking::with('listing.owner', 'student')
            ->where('status', 'paid')
            ->where('paid_at', '<', now()->subHours((int) config('kostkita.owner_response_hours')))
            ->get();

        foreach ($stale as $booking) {
            $this->reject($booking, 'Tidak ada respons pemilik dalam batas waktu.', true);
            $auto++;
        }

        return ['expired' => $expired, 'auto_rejected' => $auto];
    }

    private function generateCode(): string
    {
        do {
            $code = 'KK-' . strtoupper(Str::random(6));
        } while (Booking::where('code', $code)->exists());

        return $code;
    }

    private function makePaymentRef(string $method): string
    {
        $m = config("kostkita.payment_methods.$method", ['grup' => 'QRIS', 'prefix' => 'QR']);

        return match ($m['grup']) {
            'Transfer Bank' => $m['prefix'] . str_pad((string) random_int(0, 99999999999), 11, '0', STR_PAD_LEFT),   // nomor VA
            'QRIS'          => 'QRIS-' . strtoupper(Str::random(10)),
            default         => $m['prefix'] . '-' . strtoupper(Str::random(10)),                                    // kode e-wallet
        };
    }
}
