<?php

namespace Tests\Feature;

use App\Models\Campus;
use Tests\FeatureTestCase;

class SearchTest extends FeatureTestCase
{
    public function test_home_and_search_pages_load(): void
    {
        $this->get('/')->assertOk()->assertSee('Cari kost');
        $this->get('/kost?q=Melati')->assertOk()->assertSee('Kost Melati Telang');
    }

    public function test_price_filter(): void
    {
        $items = $this->get('/kost?max_price=700000')->assertOk()->viewData('listings')->getCollection();

        $this->assertGreaterThan(0, $items->count());
        $this->assertTrue($items->every(fn ($l) => $l->price <= 700000));
    }

    public function test_type_and_facility_filters(): void
    {
        $putri = $this->get('/kost?type=putri')->viewData('listings')->getCollection();
        $this->assertTrue($putri->isNotEmpty() && $putri->every(fn ($l) => $l->type === 'putri'));

        $ac = $this->get('/kost?f[]=ac')->viewData('listings')->getCollection();
        $this->assertTrue($ac->isNotEmpty() && $ac->every(fn ($l) => $l->facilities->contains('slug', 'ac')));
    }

    public function test_distance_filter_and_nearest_sort(): void
    {
        $utm = Campus::where('short_name', 'UTM')->first();

        $items = $this->get("/kost?campus_id={$utm->id}&max_distance=1.5&sort=nearest")->viewData('listings')->getCollection();

        $this->assertGreaterThan(0, $items->count());
        $this->assertTrue($items->every(fn ($l) => $l->distance_km <= 1.5));
        $this->assertEquals($items->pluck('distance_km')->sort()->values()->all(), $items->pluck('distance_km')->values()->all());
    }

    public function test_availability_filter_hides_full_listings(): void
    {
        $items = $this->get('/kost?available=1')->viewData('listings')->getCollection();

        $this->assertFalse($items->contains('name', 'Kost Putra Mandiri'));   // kamar penuh pada data demo
    }

    public function test_invalid_filter_values_are_rejected(): void
    {
        $this->get('/kost?max_price=abc')->assertSessionHasErrors('max_price');
        $this->get('/kost?type=bebas')->assertSessionHasErrors('type');
    }

    public function test_pending_listing_hidden_from_public_but_visible_to_admin(): void
    {
        $pending = $this->listing('Kost Baru Kamal Putra');

        $this->get('/kost')->assertDontSee('Kost Baru Kamal Putra');
        $this->get(route('listings.show', $pending))->assertNotFound();
        $this->actingAs($this->user('admin@kostkita.test'))->get(route('listings.show', $pending))->assertOk();
    }

    public function test_compare_is_limited_to_three(): void
    {
        $names = ['Kost Melati Telang', 'Kost Anggrek Kamal', 'Kost Edelweis Executive', 'Griya Kamboja'];

        foreach ($names as $n) {
            $this->post(route('compare.toggle', $this->listing($n)));
        }

        $this->assertCount(3, session('compare'));
        $this->get(route('compare.index'))->assertOk()->assertSee('Kost Melati Telang')->assertDontSee('Griya Kamboja');
    }

    public function test_detail_page_counts_a_view_once_per_session(): void
    {
        $l = $this->listing('Kost Melati Telang');
        $before = (int) $l->stats()->whereDate('date', now()->toDateString())->sum('views');

        $this->get(route('listings.show', $l))->assertOk();
        $this->get(route('listings.show', $l))->assertOk();

        $this->assertSame($before + 1, (int) $l->stats()->whereDate('date', now()->toDateString())->sum('views'));
    }

    public function test_sharing_filter_only_returns_rooms_that_fit_two_people(): void
    {
        $items = $this->get('/kost?sharing=1')->viewData('listings')->getCollection();

        $this->assertTrue($items->isNotEmpty() && $items->every(fn ($l) => $l->max_occupants >= 2));
        $this->assertTrue($items->contains('name', 'Pondok Hasan Putra'));
        $this->assertFalse($items->contains('name', 'Kost Melati Telang'));   // kamar single
    }

    public function test_sharing_room_price_is_per_person_and_room_total_is_double(): void
    {
        $l = $this->listing('Pondok Hasan Putra');

        $this->assertSame(350000, $l->price);
        $this->assertSame(700000, $l->room_total);
        $this->assertSame('/orang/bln', $l->price_unit);
        $this->assertSame('/bln', $this->listing('Kost Melati Telang')->price_unit);
        $this->get(route('listings.show', $l))->assertOk()->assertSee('/ orang / bulan', false);
    }

    public function test_telang_has_many_cheap_rooms(): void
    {
        $cheap = \App\Models\Listing::active()->where('city', 'Telang')->where('price', '<=', 500000)->count();

        $this->assertGreaterThanOrEqual(6, $cheap);
    }

    public function test_demo_reviews_come_from_utm_students_only(): void
    {
        $authors = \App\Models\Review::with('author.campus')->get()->pluck('author');

        $this->assertGreaterThan(15, $authors->count());
        $this->assertTrue($authors->every(fn ($u) => $u->campus?->short_name === 'UTM'));
    }

    public function test_full_listings_disappear_from_public_and_return_when_rooms_open(): void
    {
        $full = $this->listing('Kost Putra Mandiri');   // kamar penuh pada data demo

        $this->get('/kost?q=Putra+Mandiri')->assertDontSee('Kost Putra Mandiri');
        $this->get(route('listings.show', $full))->assertNotFound();
        $this->actingAs($full->owner)->get(route('listings.show', $full))->assertOk();   // pemilik tetap bisa melihat

        $full->update(['available_rooms' => 1]);
        $this->post('/keluar');
        $this->get('/kost?q=Putra+Mandiri')->assertSee('Kost Putra Mandiri');
        $this->get(route('listings.show', $full))->assertOk();
    }
}
