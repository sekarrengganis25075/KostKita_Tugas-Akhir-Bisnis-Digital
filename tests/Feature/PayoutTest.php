<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payout;
use App\Models\Report;
use Tests\FeatureTestCase;

class PayoutTest extends FeatureTestCase
{
    /** Booking baru yang sudah dibayar dan dikonfirmasi pemilik. */
    private function confirmedBooking(int $inDays = 10): Booking
    {
        $student = $this->user('naya@kostkita.test');
        $listing = $this->listing('Griya Kamboja');

        $this->actingAs($student)->post(route('bookings.store', $listing), [
            'check_in' => now()->addDays($inDays)->toDateString(), 'duration_months' => 6, 'payment_method' => 'qris', 'agree' => '1',
        ])->assertSessionHasNoErrors();

        $b = Booking::where('user_id', $student->id)->where('listing_id', $listing->id)->latest('id')->firstOrFail();
        $this->actingAs($student)->post(route('bookings.pay', $b));
        $this->actingAs($listing->owner)->post(route('owner.bookings.confirm', $b))->assertSessionHas('success');

        return $b->fresh();
    }

    public function test_confirming_a_booking_schedules_payout_for_day_after_check_in_minus_commission(): void
    {
        $b = $this->confirmedBooking(10);
        $payout = Payout::where('booking_id', $b->id)->firstOrFail();

        $this->assertSame($b->dp_amount - $b->commission_amount, $payout->amount);
        $this->assertSame($b->commission_amount, $payout->commission);
        $this->assertSame($b->check_in->copy()->addDay()->toDateString(), $payout->due_date->toDateString());
        $this->assertSame('scheduled', $payout->state);        // check-in masih 10 hari lagi
        $this->assertSame($b->listing->user_id, $payout->user_id);
    }

    public function test_cancelling_a_confirmed_booking_cancels_its_payout(): void
    {
        $b = $this->confirmedBooking(10);

        $this->actingAs($b->student)->post(route('bookings.cancel', $b));

        $this->assertSame('cancelled', Payout::where('booking_id', $b->id)->first()->status);
    }

    public function test_admin_can_release_payout_only_after_due_date(): void
    {
        $b = $this->confirmedBooking(10);
        $payout = Payout::where('booking_id', $b->id)->firstOrFail();
        $admin = $this->user('admin@kostkita.test');

        // Belum waktunya
        $this->actingAs($admin)->post(route('admin.payouts.pay', $payout))->assertSessionHas('error');
        $this->assertSame('scheduled', $payout->fresh()->status);

        // Setelah H+1 tiba
        $payout->update(['due_date' => today()]);
        $this->actingAs($admin)->post(route('admin.payouts.pay', $payout), ['reference' => 'TRF-12345'])->assertSessionHas('success');

        $payout->refresh();
        $this->assertSame('paid', $payout->status);
        $this->assertSame('TRF-12345', $payout->reference);
        $this->assertNotNull($payout->paid_at);
        $this->assertTrue($payout->owner->notifications()->get()->contains(fn ($n) => ($n->data['title'] ?? null) === 'Dana booking sudah dicairkan'));

        // Tidak bisa dicairkan dua kali
        $this->actingAs($admin)->post(route('admin.payouts.pay', $payout))->assertSessionHas('error');
    }

    public function test_pages_are_role_protected_and_owner_only_sees_own_payouts(): void
    {
        $owner = $this->user('owner1@kostkita.test');

        $this->get(route('owner.payouts.index'))->assertRedirect(route('login'));
        $this->actingAs($this->user('naya@kostkita.test'))->get(route('owner.payouts.index'))->assertForbidden();
        $this->actingAs($this->user('naya@kostkita.test'))->get(route('admin.payouts.index'))->assertForbidden();
        $this->actingAs($owner)->post(route('admin.payouts.pay', Payout::firstOrFail()))->assertForbidden();

        $res = $this->actingAs($owner)->get(route('owner.payouts.index'))->assertOk()->assertSee('Pencairan dana');
        $this->assertTrue($res->viewData('payouts')->getCollection()->every(fn ($p) => $p->user_id === $owner->id));
        $this->actingAs($this->user('admin@kostkita.test'))->get(route('admin.payouts.index'))->assertOk();
    }

    public function test_demo_data_has_paid_due_and_scheduled_payouts(): void
    {
        $states = Payout::all()->map->state->unique()->all();

        $this->assertContains('paid', $states);
        $this->assertContains('due', $states);
        $this->assertContains('scheduled', $states);
    }

    public function test_report_older_than_24_hours_is_flagged_overdue_for_admin(): void
    {
        $overdue = Report::where('status', 'open')->get()->first(fn ($r) => $r->is_overdue);
        $this->assertNotNull($overdue, 'Data contoh harus punya komplain terbuka yang terlambat.');
        $this->assertGreaterThan(24, $overdue->created_at->diffInHours(now()));

        $fresh = Report::create([
            'user_id' => $this->user('naya@kostkita.test')->id, 'listing_id' => $this->listing('Kost Melati Telang')->id,
            'reason' => 'lainnya', 'detail' => 'Komplain baru yang belum lewat batas waktu respons admin.',
        ]);
        $this->assertFalse($fresh->is_overdue);
        $this->assertGreaterThanOrEqual(23, $fresh->hours_left);

        $this->actingAs($this->user('admin@kostkita.test'))->get(route('admin.reports.index'))
            ->assertOk()->assertSee('Terlambat')->assertSee('Sisa');
    }

    public function test_resolved_report_is_never_overdue(): void
    {
        $r = Report::where('status', 'open')->firstOrFail();
        $r->update(['status' => 'resolved', 'created_at' => now()->subDays(3)]);

        $this->assertFalse($r->fresh()->is_overdue);
    }
}
