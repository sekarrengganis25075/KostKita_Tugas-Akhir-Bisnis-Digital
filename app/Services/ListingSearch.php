<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Pencarian & filter kost (harga, jarak ke kampus, fasilitas, tipe, ketersediaan).
 * Jarak dihitung di PHP (Haversine) supaya portabel di SQLite maupun MySQL.
 */
class ListingSearch
{
    public const SORTS = [
        'recommended' => 'Rekomendasi',
        'nearest'     => 'Terdekat ke kampus',
        'cheapest'    => 'Termurah',
        'priciest'    => 'Termahal',
        'rating'      => 'Rating tertinggi',
        'newest'      => 'Terbaru',
    ];

    public function results(array $f): Collection
    {
        $query = Listing::query()
            ->visible()
            ->with(['photos', 'facilities', 'owner', 'campus'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');

        if ($q = trim((string) ($f['q'] ?? ''))) {
            $query->where(function ($w) use ($q) {
                $like = '%' . $q . '%';
                $w->where('name', \App\Support\Format::likeOp(), $like)
                    ->orWhere('address', \App\Support\Format::likeOp(), $like)
                    ->orWhere('city', \App\Support\Format::likeOp(), $like)
                    ->orWhere('description', \App\Support\Format::likeOp(), $like);
            });
        }
        if (! empty($f['min_price'])) {
            $query->where('price', '>=', (int) $f['min_price']);
        }
        if (! empty($f['max_price'])) {
            $query->where('price', '<=', (int) $f['max_price']);
        }
        if (! empty($f['type']) && array_key_exists($f['type'], config('kostkita.types'))) {
            $query->where('type', $f['type']);
        }
        if (! empty($f['available'])) {
            $query->where('available_rooms', '>', 0);
        }
        if (! empty($f['sharing'])) {
            $query->where('max_occupants', '>=', 2);
        }
        if (! empty($f['verified'])) {
            $query->where('is_verified', true);
        }
        foreach ((array) ($f['f'] ?? []) as $slug) {
            $query->whereHas('facilities', fn ($w) => $w->where('slug', $slug));
        }

        $items = $query->get();

        $campus = ! empty($f['campus_id']) ? Campus::find($f['campus_id']) : null;
        foreach ($items as $item) {
            $item->setAttribute('distance_km', $item->distanceTo($campus));
        }

        if ($campus && ! empty($f['max_distance'])) {
            $max = (float) $f['max_distance'];
            $items = $items->filter(fn ($l) => $l->distance_km <= $max);
        }

        return $this->sort($items, $f['sort'] ?? 'recommended', (bool) $campus)->values();
    }

    public function paginate(array $filters, Request $request, int $perPage = 9): LengthAwarePaginator
    {
        $items = $this->results($filters);
        $page = LengthAwarePaginator::resolveCurrentPage();

        return (new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url()]
        ))->appends($filters);
    }

    private function sort(Collection $items, string $sort, bool $hasCampus): Collection
    {
        $recommended = fn ($a, $b) => [$b->priority, (int) ($b->available_rooms > 0), (int) $b->is_verified, (float) $b->reviews_avg_rating, $b->id]
            <=> [$a->priority, (int) ($a->available_rooms > 0), (int) $a->is_verified, (float) $a->reviews_avg_rating, $a->id];

        return match (true) {
            $sort === 'nearest' && $hasCampus => $items->sort(fn ($a, $b) => $a->distance_km <=> $b->distance_km),
            $sort === 'cheapest'  => $items->sort(fn ($a, $b) => $a->price <=> $b->price),
            $sort === 'priciest'  => $items->sort(fn ($a, $b) => $b->price <=> $a->price),
            $sort === 'rating'    => $items->sort(fn ($a, $b) => [(float) $b->reviews_avg_rating, $b->reviews_count] <=> [(float) $a->reviews_avg_rating, $a->reviews_count]),
            $sort === 'newest'    => $items->sort(fn ($a, $b) => $b->id <=> $a->id),
            default               => $items->sort($recommended),
        };
    }
}
