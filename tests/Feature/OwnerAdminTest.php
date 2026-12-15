<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Facility;
use App\Models\Report;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\FeatureTestCase;

class OwnerAdminTest extends FeatureTestCase
{
    private function listingPayload(array $over = []): array
    {
        return array_merge([
            'name' => 'Kost Uji Coba Asri', 'type' => 'campur', 'description' => 'Kost uji coba dengan deskripsi yang cukup panjang untuk lolos validasi.',
            'address' => 'Jl. Contoh No. 1', 'city' => 'Bangkalan', 'campus_id' => Campus::first()->id,
            'latitude' => '-7.2800000', 'longitude' => '112.7900000', 'price' => 800000, 'room_size' => '3x4',
            'total_rooms' => 5, 'available_rooms' => 2, 'deposit' => '', 'electricity_fee' => '', 'water_fee' => '',
            'facilities' => [Facility::first()->id], 'rules' => "Jam malam 22.00\nTamu maksimal 21.00",
            'photos' => [UploadedFile::fake()->image('kamar.jpg', 800, 600)],
        ], $over);
    }

    public function test_route_protection_by_role(): void
    {
        $this->get('/pemilik')->assertRedirect(route('login'));
        $this->actingAs($this->user('naya@kostkita.test'))->get('/pemilik')->assertForbidden();
        $this->actingAs($this->user('owner1@kostkita.test'))->get('/admin')->assertForbidden();
        $this->actingAs($this->user('admin@kostkita.test'))->get('/admin')->assertOk();
        $this->actingAs($this->user('owner1@kostkita.test'))->get('/pemilik')->assertOk();
    }

    public function test_owner_creates_listing_that_waits_for_verification(): void
    {
        Storage::fake('public');
        $owner = $this->user('owner3@kostkita.test');

        $this->actingAs($owner)->post(route('owner.listings.store'), $this->listingPayload())->assertSessionHasNoErrors()->assertRedirect(route('owner.listings.index'));

        $listing = $owner->listings()->where('name', 'Kost Uji Coba Asri')->firstOrFail();
        $this->assertSame('pending', $listing->status);
        $this->assertFalse($listing->is_verified);
        $this->assertSame(0, $listing->deposit);          // biaya kosong -> 0
        $this->assertCount(1, $listing->photos);
        Storage::disk('public')->assertExists($listing->photos->first()->path);
    }

    public function test_listing_form_validation(): void
    {
        Storage::fake('public');
        $owner = $this->user('owner3@kostkita.test');

        $this->actingAs($owner)->post(route('owner.listings.store'), $this->listingPayload(['photos' => [], 'price' => 5000, 'available_rooms' => 99, 'latitude' => '999']))
            ->assertSessionHasErrors(['photos', 'price', 'available_rooms', 'latitude']);

        $this->actingAs($owner)->post(route('owner.listings.store'), $this->listingPayload(['photos' => [UploadedFile::fake()->create('dok.pdf', 100, 'application/pdf')]]))
            ->assertSessionHasErrors('photos.0');
    }

    public function test_free_plan_listing_limit_is_enforced(): void
    {
        Storage::fake('public');

        $this->actingAs($this->user('owner2@kostkita.test'))->post(route('owner.listings.store'), $this->listingPayload())
            ->assertRedirect(route('owner.listings.index'))->assertSessionHas('error');
        $this->assertDatabaseMissing('listings', ['name' => 'Kost Uji Coba Asri']);
    }

    public function test_owner_cannot_edit_or_delete_other_owners_listing(): void
    {
        $theirs = $this->listing('Kost Melati Telang');
        $owner2 = $this->user('owner2@kostkita.test');

        $this->actingAs($owner2)->get(route('owner.listings.edit', $theirs))->assertNotFound();
        $this->actingAs($owner2)->delete(route('owner.listings.destroy', $theirs))->assertNotFound();
        $this->assertDatabaseHas('listings', ['id' => $theirs->id]);
    }

    public function test_room_availability_update_notifies_favoriting_students(): void
    {
        $full = $this->listing('Kost Putra Mandiri');          // penuh; Naya memfavoritkan
        $naya = $this->user('naya@kostkita.test');
        $before = $naya->notifications()->count();

        $this->actingAs($full->owner)->patch(route('owner.listings.availability', $full), ['available_rooms' => 2])->assertSessionHas('success');

        $this->assertSame(2, $full->fresh()->available_rooms);
        $this->assertSame($before + 1, $naya->notifications()->count());

        $this->actingAs($full->owner)->patch(route('owner.listings.availability', $full), ['available_rooms' => 999])->assertSessionHasErrors('available_rooms');
    }

    public function test_premium_stats_are_gated_by_plan(): void
    {
        $this->actingAs($this->user('owner1@kostkita.test'))->get('/pemilik')->assertOk()->assertDontSee('Statistik tersedia di paket Premium');
        $this->actingAs($this->user('owner2@kostkita.test'))->get('/pemilik')->assertOk()->assertSee('Statistik tersedia di paket Premium');
    }

    public function test_owner_can_subscribe_to_a_plan(): void
    {
        $owner = $this->user('owner2@kostkita.test');

        $this->actingAs($owner)->post(route('owner.plans.subscribe'), ['plan' => 'free', 'payment_method' => 'qris'])->assertSessionHasErrors('plan');
        $this->actingAs($owner)->post(route('owner.plans.subscribe'), ['plan' => 'premium', 'payment_method' => 'qris'])->assertSessionHas('success');

        $this->assertSame('premium', $owner->fresh()->active_plan);
        $this->assertDatabaseHas('subscriptions', ['user_id' => $owner->id, 'plan' => 'premium', 'amount' => 99000]);
    }

    public function test_admin_verifies_and_rejects_listings(): void
    {
        $admin = $this->user('admin@kostkita.test');
        $pending = $this->listing('Kost Baru Kamal Putra');

        $this->actingAs($admin)->post(route('admin.listings.reject', $pending), [])->assertSessionHasErrors('admin_note');
        $this->actingAs($admin)->post(route('admin.listings.reject', $pending), ['admin_note' => 'Foto kurang jelas, mohon unggah ulang'])->assertSessionHas('success');
        $this->assertSame('rejected', $pending->fresh()->status);

        $this->actingAs($admin)->post(route('admin.listings.verify', $pending))->assertSessionHas('success');
        $pending->refresh();
        $this->assertSame('active', $pending->status);
        $this->assertTrue($pending->is_verified);
        $this->get(route('listings.show', $pending))->assertOk();
    }

    public function test_admin_suspends_user_and_resolves_report(): void
    {
        $admin = $this->user('admin@kostkita.test');
        $naya = $this->user('naya@kostkita.test');

        $this->actingAs($admin)->post(route('admin.users.suspend', $naya))->assertSessionHas('success');
        $this->assertTrue($naya->fresh()->is_suspended);
        $this->actingAs($admin)->post(route('admin.users.suspend', $admin))->assertSessionHas('error');

        $report = Report::firstOrFail();
        $this->actingAs($admin)->put(route('admin.reports.update', $report), ['action' => 'resolve', 'admin_note' => 'Sudah dikonfirmasi ke pemilik', 'suspend_listing' => '1'])->assertSessionHas('success');
        $this->assertSame('resolved', $report->fresh()->status);
        $this->assertSame('suspended', $report->listing->fresh()->status);
    }

    public function test_listing_report_validation_and_duplicate_prevention(): void
    {
        $naya = $this->user('naya@kostkita.test');
        $l = $this->listing('Kost Melati Telang');

        $this->actingAs($naya)->post(route('reports.store', $l), ['reason' => 'penipuan', 'detail' => 'pendek'])->assertSessionHasErrors('detail');
        $this->actingAs($naya)->post(route('reports.store', $l), ['reason' => 'penipuan', 'detail' => 'Foto di iklan berbeda jauh dengan kondisi asli.'])->assertSessionHas('success');
        $this->actingAs($naya)->post(route('reports.store', $l), ['reason' => 'penipuan', 'detail' => 'Foto di iklan berbeda jauh dengan kondisi asli.'])->assertSessionHas('error');
        $this->actingAs($l->owner)->post(route('reports.store', $l), ['reason' => 'penipuan', 'detail' => 'Melaporkan listing sendiri tidak boleh.'])->assertForbidden();
    }

    public function test_whatsapp_contact_is_locked_until_owner_confirms_booking(): void
    {
        $l = $this->listing('Kost Melati Telang');
        $naya = $this->user('naya@kostkita.test');

        $this->get(route('listings.contact', $l))->assertRedirect(route('login'));

        $this->actingAs($naya)->from(route('listings.show', $l))->get(route('listings.contact', $l))
            ->assertRedirect(route('listings.show', $l))->assertSessionHas('error');
    }

    public function test_favorites_and_notifications(): void
    {
        $naya = $this->user('naya@kostkita.test');
        $l = $this->listing('Kost Anggrek Kamal');

        $this->actingAs($naya)->post(route('favorites.toggle', $l))->assertSessionHas('success');
        $this->assertTrue($naya->favorites()->where('listings.id', $l->id)->exists());
        $this->actingAs($naya)->get(route('favorites.index'))->assertOk()->assertSee('Kost Anggrek Kamal');

        $this->actingAs($naya)->get(route('notifications.index'))->assertOk()->assertSee('Selamat datang');
        $this->actingAs($naya)->post(route('notifications.readAll'));
        $this->assertSame(0, $naya->unreadNotifications()->count());
    }
}
