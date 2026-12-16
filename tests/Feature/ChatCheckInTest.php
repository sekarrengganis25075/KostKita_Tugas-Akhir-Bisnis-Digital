<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Message;
use Tests\FeatureTestCase;

class ChatCheckInTest extends FeatureTestCase
{
    public function test_student_can_chat_owner_and_phone_numbers_are_masked_before_confirmation(): void
    {
        $student = $this->user('fauzi@kostkita.test');
        $listing = $this->listing('Griya Kamboja');

        $this->actingAs($student)->get(route('chat.start', $listing))->assertRedirect(route('chat.show', [$listing, $student->id]));

        $this->actingAs($student)->post(route('chat.store', [$listing, $student->id]), ['body' => 'Halo, WA saya 081234567890 ya'])
            ->assertRedirect();

        $m = Message::latest('id')->first();
        $this->assertStringNotContainsString('081234567890', $m->body);
        $this->assertStringContainsString('[nomor disembunyikan]', $m->body);

        $this->actingAs($listing->owner)->get(route('chat.show', [$listing, $student->id]))->assertOk()->assertSee('nomor disembunyikan');
    }

    public function test_third_parties_cannot_read_a_thread(): void
    {
        $student = $this->user('fauzi@kostkita.test');
        $other = $this->user('naya@kostkita.test');
        $listing = $this->listing('Griya Kamboja');

        $this->actingAs($other)->get(route('chat.show', [$listing, $student->id]))->assertForbidden();
        $this->actingAs($this->user('owner2@kostkita.test'))->get(route('chat.show', [$listing, $student->id]))->assertForbidden();
    }

    public function test_empty_message_is_rejected(): void
    {
        $student = $this->user('fauzi@kostkita.test');
        $listing = $this->listing('Griya Kamboja');

        $this->actingAs($student)->post(route('chat.store', [$listing, $student->id]), ['body' => ''])->assertSessionHasErrors('body');
    }

    public function test_payment_window_is_15_minutes(): void
    {
        $student = $this->user('naya@kostkita.test');
        $listing = $this->listing('Griya Kamboja');
        $this->actingAs($student)->post(route('bookings.store', $listing), [
            'check_in' => now()->toDateString(), 'duration_months' => 6, 'payment_method' => 'qris', 'agree' => '1',
        ])->assertSessionHasNoErrors();

        $b = Booking::where('user_id', $student->id)->latest('id')->firstOrFail();
        $this->assertEqualsWithDelta(15, now()->diffInMinutes($b->expires_at, false), 1);
    }

    public function test_owner_verifies_check_in_with_correct_voucher_code_only(): void
    {
        $student = $this->user('naya@kostkita.test');
        $listing = $this->listing('Griya Kamboja');
        $this->actingAs($student)->post(route('bookings.store', $listing), [
            'check_in' => now()->toDateString(), 'duration_months' => 6, 'payment_method' => 'qris', 'agree' => '1',
        ])->assertSessionHasNoErrors();
        $b = Booking::where('user_id', $student->id)->latest('id')->firstOrFail();
        $this->actingAs($student)->post(route('bookings.pay', $b));
        $this->actingAs($listing->owner)->post(route('owner.bookings.confirm', $b))->assertSessionHas('success');

        $this->actingAs($listing->owner)->post(route('owner.bookings.checkin', $b), ['code' => 'SALAH123'])->assertSessionHas('error');
        $this->assertNull($b->fresh()->checked_in_at);

        $this->actingAs($listing->owner)->post(route('owner.bookings.checkin', $b), ['code' => strtolower($b->code)])->assertSessionHas('success');
        $this->assertNotNull($b->fresh()->checked_in_at);

        $this->actingAs($this->user('owner2@kostkita.test'))->post(route('owner.bookings.checkin', $b), ['code' => $b->code])->assertForbidden();
    }

    public function test_logged_in_pages_are_not_cacheable(): void
    {
        $this->actingAs($this->user('naya@kostkita.test'))->get(route('bookings.index'))
            ->assertHeader('Cache-Control');
        $res = $this->actingAs($this->user('naya@kostkita.test'))->get(route('bookings.index'));
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
    }

    public function test_owner_can_save_bank_account(): void
    {
        $o = $this->user('owner9@kostkita.test');
        $this->actingAs($o)->put(route('profile.update'), [
            'name' => $o->name, 'phone' => $o->phone, 'bank_name' => 'BCA', 'bank_account_number' => '1234567890', 'bank_account_name' => 'HAMID',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($o->fresh()->hasBankAccount());

        $this->actingAs($o)->put(route('profile.update'), [
            'name' => $o->name, 'phone' => $o->phone, 'bank_account_number' => 'abc',
        ])->assertSessionHasErrors('bank_account_number');
    }

    public function test_every_active_listing_is_verified_in_seed(): void
    {
        $this->assertSame(0, \App\Models\Listing::where('status', 'active')->where('is_verified', false)->count());
    }
}
