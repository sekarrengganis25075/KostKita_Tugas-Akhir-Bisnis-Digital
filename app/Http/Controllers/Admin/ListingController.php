<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Notifications\GeneralNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $q = trim((string) $request->query('q'));

        $listings = Listing::with('owner', 'photos', 'campus')
            ->when(in_array($status, ['pending', 'active', 'rejected', 'suspended'], true), fn ($x) => $x->where('status', $status))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', \App\Support\Format::likeOp(), "%$q%")->orWhere('address', \App\Support\Format::likeOp(), "%$q%")))
            ->latest()->paginate(10)->withQueryString();

        return view('admin.listings', [
            'listings' => $listings,
            'status'   => $status,
            'q'        => $q,
            'counts'   => Listing::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function verify(Listing $listing): RedirectResponse
    {
        $listing->update(['status' => 'active', 'is_verified' => true, 'verified_at' => now(), 'admin_note' => null]);

        $listing->owner->notify(new GeneralNotice(
            'Listing terverifikasi ✅',
            "{$listing->name} sudah tayang dengan lencana Terverifikasi.",
            route('listings.show', $listing),
            'mint'
        ));

        return back()->with('success', "{$listing->name} diverifikasi dan tayang.");
    }

    public function reject(Request $request, Listing $listing): RedirectResponse
    {
        return $this->changeStatus($request, $listing, 'rejected', 'Listing ditolak', 'rose');
    }

    public function suspend(Request $request, Listing $listing): RedirectResponse
    {
        return $this->changeStatus($request, $listing, 'suspended', 'Listing ditangguhkan', 'rose');
    }

    public function reactivate(Listing $listing): RedirectResponse
    {
        $listing->update(['status' => 'active', 'admin_note' => null]);

        return back()->with('success', "{$listing->name} diaktifkan kembali.");
    }

    private function changeStatus(Request $request, Listing $listing, string $status, string $title, string $tone): RedirectResponse
    {
        $data = $request->validate(['admin_note' => ['required', 'string', 'min:5', 'max:500']], [
            'admin_note.required' => 'Alasan wajib diisi agar pemilik tahu apa yang perlu diperbaiki.',
        ]);

        $listing->update(['status' => $status, 'is_verified' => false, 'admin_note' => $data['admin_note']]);

        $listing->owner->notify(new GeneralNotice(
            $title,
            "{$listing->name}: {$data['admin_note']}",
            route('owner.listings.edit', $listing),
            $tone
        ));

        return back()->with('success', "Status {$listing->name} diubah menjadi " . $listing->status_label . '.');
    }
}
