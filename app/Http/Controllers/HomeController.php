<?php

namespace App\Http\Controllers;

use App\Models\Campus;
use App\Models\Facility;
use App\Models\Listing;
use App\Services\ListingSearch;

class HomeController extends Controller
{
    public function index(ListingSearch $search)
    {
        return view('home', [
            'campuses'   => Campus::orderBy('name')->get(),
            'facilities' => Facility::orderBy('name')->get(),
            'featured'   => $search->results([])->take(6),
            'stats'      => [
                'listings' => Listing::visible()->count(),
                'areas'    => Listing::visible()->distinct()->count('city'),
                'verified' => Listing::visible()->where('is_verified', true)->count(),
            ],
        ]);
    }
}
