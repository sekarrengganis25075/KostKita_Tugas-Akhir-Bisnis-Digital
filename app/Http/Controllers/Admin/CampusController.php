<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CampusController extends Controller
{
    public function index()
    {
        return view('admin.campuses', ['campuses' => Campus::orderBy('city')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Campus::create($this->validated($request));

        return back()->with('success', 'Kampus ditambahkan.');
    }

    public function update(Request $request, Campus $campus): RedirectResponse
    {
        $campus->update($this->validated($request));

        return back()->with('success', 'Kampus diperbarui.');
    }

    public function destroy(Campus $campus): RedirectResponse
    {
        $campus->delete();

        return back()->with('success', 'Kampus dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name'       => ['required', 'string', 'max:120'],
            'short_name' => ['required', 'string', 'max:20'],
            'city'       => ['required', 'string', 'max:80'],
            'latitude'   => ['required', 'numeric', 'between:-90,90'],
            'longitude'  => ['required', 'numeric', 'between:-180,180'],
        ]);
    }
}
