<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function pricing()
    {
        return view('pages.pricing', ['plans' => config('kostkita.plans')]);
    }

    public function privacy()
    {
        return view('pages.privacy');
    }
}
