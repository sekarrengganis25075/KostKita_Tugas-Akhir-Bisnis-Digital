<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Services\BookingService;
use Tests\FeatureTestCase;

class BookingFlowTest extends FeatureTestCase
{
    private function book(string $studentEmail = 'naya@kostkita.test', string $listing = 'Griya Kamboja', int $inDays = 10)
    {
        $student = $this->user($studentEmail);
        $l = $this->listing($listing);

        $this->actingAs($student)->post(route('bookings.store', $l), [
            'check_in' => now()->addDays($inDays)->toDateString(), 'duration_months' => 6,
            'payment_method' => 'qris', 'agree' => '1',
        ])->assertSessionHasNoErrors();

        return Booking::where('user_id', $student->id)->where('listing_id', $l->id)->latest('id')->firstOrFail();
    }

    public function test_booking_requires_agreement_and_valid_dates(): void
    {
        $l = $this->listing('Griya Kamboja');
        $naya = $this->user('naya@kostkita.test');

        $this->actingAs($naya)->post(route('bookings.store', $l), ['check_in' => now()->subDay()->toDateString(), 'duration_months' => 6, 'payment_method' => 'qris'])
            ->assertSessionHasErrors(['check_in', 'agree']);
        $this->actingAs($naya)->post(route('bookings.store', $l), ['check_in' => now()->addDay()->toDateString(), 'duration_months' => 99, 'payment_method' => 'bitcoin', 'agree' => '1'])
            ->assertSessionHasErrors(['duration_months', 'payment_method']);
    }

    public function test_cost_breakdown_is_calculated_transparently(): void
    {
        $b = $this->book();

        $this->assertSame('pending_payment', $b->status);
        $this->assertSame(0.30 * 480000, (float) $b->dp_amount);
        $this->assertSame($b->dp_amount + 2500, $b->total_amount);
        $this->assertSame((int) round(480000 * 0.05), $b->commission_amount);
    }

    public function test_cannot_book_same_listing_twice_or_a_full_listing(): void
    {
        $this->book();
        $naya = $this->user('naya@kostkita.test');

        $this->actingAs($naya)->post(route('bookings.store', $this->listing('Griya Kamboja')), [
            'check_in' => now()->addDays(5)->toDateString(), 'duration_months' => 3, 'payment_method' => 'qris', 'agree' => '1',
        ])->assertSessionHasErrors('booking');

        $this->actingAs($this->user('alya@kostkita.test'))->post(route('bookings.store', $this->listing('Kost Putra Mandiri')), [
            'check_in' => now()->addDays(5)->toDateString(), 'duration_months' => 3, 'payment_method' => 'qris', 'agree' => '1',
        ])->assertSessionHasErrors('booking');
    }

    public function test_full_flow_pay_confirm_and_review(): void
    {
        $b = $this->book();
        $listing = $b->listing;
        $rooms = $listing->available_rooms;

        $this->actingAs($b->student)->post(route('bookings.pay', $b))->assertSessionHas('success');
        $this->assertSame('paid', $b->fresh()->status);

        $this->actingAs($listing->owner)->post(route('owner.bookings.confirm', $b), ['owner_note' => 'Kamar 3'])->assertSessionHas('success');
        $this->assertSame('confirmed', $b->fresh()->status);
        $this->assertSame($rooms - 1, $listing->fresh()->available_rooms);

        $this->actingAs($b->student)->post(route('reviews.store', $listing), ['rating' => 5, 'comment' => 'Kost nyaman dan pemiliknya ramah sekali.'])->assertSessionHas('success');
        $this->assertDatabaseHas('reviews', ['listing_id' => $listing->id, 'user_id' => $b->user_id, 'rating' => 5]);
    }

    public function test_review_is_blocked_without_confirmed_booking(): void
    {
        $this->actingAs($this->user('naya@kostkita.test'))
            ->post(route('reviews.store', $this->listing('Griya Kamboja')), ['rating' => 4, 'comment' => 'Belum pernah menghuni tapi mau mengulas'])
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('reviews', ['listing_id' => $this->listing('Griya Kamboja')->id, 'user_id' => $this->user('naya@kostkita.test')->id]);
    }

    public function test_owner_rejection_refunds_100_percent(): void
    {
        $b = $this->book();
        $this->actingAs($b->student)->post(route('bookings.pay', $b));

        $this->actingAs($b->listing->owner)->post(route('owner.bookings.reject', $b), [])->assertSessionHasErrors('owner_note');
        $this->actingAs($b->listing->owner)->post(route('owner.bookings.reject', $b), ['owner_note' => 'Kamar sedang renovasi'])->assertSessionHas('success');

        $b->refresh();
        $this->assertSame('rejected', $b->status);
        $this->assertSame($b->total_amount, $b->refund_amount);
    }

    public function test_owner_cannot_manage_other_owners_booking(): void
    {
        $b = $this->book();
        $this->actingAs($b->student)->post(route('bookings.pay', $b));

        $this->actingAs($this->user('owner2@kostkita.test'))->post(route('owner.bookings.confirm', $b))->assertNotFound();
    }

    public function test_student_cannot_open_someone_elses_booking(): void
    {
        $b = $this->book();

        $this->actingAs($this->user('alya@kostkita.test'))->get(route('bookings.show', $b))->assertNotFound();
    }

    public function test_cancellation_refund_policy(): void
    {
        $early = $this->book('naya@kostkita.test', 'Griya Kamboja', 10);
        $this->actingAs($early->student)->post(route('bookings.pay', $early));
        $this->actingAs($early->student)->post(route('bookings.cancel', $early));
        $early->refresh();
        $this->assertSame('cancelled', $early->status);
        $this->assertSame($early->total_amount - 5000, $early->refund_amount);

        $late = $this->book('alya@kostkita.test', 'Kost Alun-alun Hijau', 1);
        $this->actingAs($late->student)->post(route('bookings.pay', $late));
        $this->actingAs($late->student)->post(route('bookings.cancel', $late));
        $this->assertSame(0, $late->fresh()->refund_amount);
    }

    public function test_stale_bookings_expire_and_unanswered_ones_are_auto_refunded(): void
    {
        $unpaid = $this->book('naya@kostkita.test', 'Griya Kamboja');
        $unpaid->update(['expires_at' => now()->subMinute()]);

        $unanswered = $this->book('alya@kostkita.test', 'Kost Alun-alun Hijau');
        $this->actingAs($unanswered->student)->post(route('bookings.pay', $unanswered));
        $unanswered->update(['paid_at' => now()->subHours(25)]);

        $result = app(BookingService::class)->expireStale();

        $this->assertSame('expired', $unpaid->fresh()->status);
        $this->assertSame('rejected', $unanswered->fresh()->status);
        $this->assertSame($unanswered->total_amount, $unanswered->fresh()->refund_amount);
        $this->assertGreaterThanOrEqual(1, $result['expired']);
        $this->assertSame(1, $result['auto_rejected']);
    }

    public function test_payment_webhook_verifies_signature_and_amount(): void
    {
        $b = $this->book();
        $secret = config('kostkita.webhook_secret');
        $sig = fn ($amount) => hash('sha512', $b->code . '200' . $amount . $secret);
        $payload = fn ($amount, $signature) => ['order_id' => $b->code, 'status_code' => '200', 'gross_amount' => (string) $amount, 'signature_key' => $signature, 'transaction_status' => 'settlement', 'transaction_id' => 'TRX-1'];

        $this->postJson('/webhook/payment', $payload($b->total_amount, 'palsu'))->assertForbidden();
        $this->assertSame('pending_payment', $b->fresh()->status);

        $this->postJson('/webhook/payment', $payload(1, $sig(1)))->assertStatus(422);
        $this->assertSame('pending_payment', $b->fresh()->status);

        $this->postJson('/webhook/payment', $payload($b->total_amount, $sig($b->total_amount)))->assertOk();
        $this->assertSame('paid', $b->fresh()->status);

        // idempoten: dipanggil lagi tidak mengubah apa pun
        $this->postJson('/webhook/payment', $payload($b->total_amount, $sig($b->total_amount)))->assertOk();
        $this->assertSame('paid', $b->fresh()->status);
    }

    public function test_each_payment_method_gets_its_own_reference_format(): void
    {
        $naya = $this->user('naya@kostkita.test');
        $l = $this->listing('Griya Kamboja');
        $cases = ['bca' => '/^8801\d{11}$/', 'mandiri' => '/^8804\d{11}$/', 'gopay' => '/^GP-[A-Z0-9]{10}$/', 'qris' => '/^QRIS-[A-Z0-9]{10}$/'];

        foreach ($cases as $method => $pattern) {
            $this->actingAs($naya)->post(route('bookings.store', $l), [
                'check_in' => now()->addDays(10)->toDateString(), 'duration_months' => 3, 'payment_method' => $method, 'agree' => '1',
            ])->assertSessionHasNoErrors();
            $b = Booking::where('user_id', $naya->id)->where('listing_id', $l->id)->latest('id')->first();
            $this->assertMatchesRegularExpression($pattern, $b->payment_ref, $method);
            $this->assertSame($method, $b->payment_method);
            $b->update(['status' => 'cancelled']);   // supaya booking berikutnya tidak bentrok
        }
    }

    public function test_payment_page_shows_instructions_and_confirm_button(): void
    {
        $b = $this->book();

        $this->actingAs($b->student)->get(route('bookings.show', $b))
            ->assertOk()->assertSee('Instruksi Pembayaran')->assertSee('Konfirmasi Pembayaran')->assertSee($b->code);
    }

    public function test_live_poll_reports_unread_and_booking_status_only_to_involved_users(): void
    {
        $booking = $this->book();
        $naya = $this->user('naya@kostkita.test');
        $other = $this->user('alya@kostkita.test');

        $this->actingAs($naya)->getJson(route('live.poll', ['booking' => $booking->code]))
            ->assertOk()->assertJsonStructure(['unread', 'fresh'])->assertJsonPath('booking.status', $booking->status);

        $this->actingAs($other)->getJson(route('live.poll', ['booking' => $booking->code]))
            ->assertOk()->assertJsonMissingPath('booking');

        auth()->logout();
        $this->getJson(route('live.poll'))->assertUnauthorized();
    }

    public function test_whatsapp_chat_opens_only_after_confirmation_and_includes_code(): void
    {
        $booking = $this->book();
        $naya = $this->user('naya@kostkita.test');
        $url = route('listings.contact', $booking->listing) . '?booking=' . $booking->code;

        $this->actingAs($naya)->get($url)->assertSessionHas('error');

        $booking->update(['status' => 'confirmed']);
        $res = $this->actingAs($naya)->get($url);

        $res->assertRedirectContains('https://wa.me/');
        $this->assertStringContainsString(rawurlencode($booking->code), $res->headers->get('Location'));
    }
}
