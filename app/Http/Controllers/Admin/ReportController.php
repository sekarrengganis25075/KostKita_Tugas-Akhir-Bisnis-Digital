<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Notifications\GeneralNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'open');

        $reports = Report::with('reporter', 'listing.owner', 'booking')
            ->when(in_array($status, ['open', 'resolved', 'dismissed'], true), fn ($q) => $q->where('status', $status))
            ->when($status === 'open', fn ($q) => $q->oldest(), fn ($q) => $q->latest())   // yang terbuka: paling lama (paling mendesak) di atas
            ->paginate(10)->withQueryString();

        return view('admin.reports', ['reports' => $reports, 'status' => $status]);
    }

    public function update(Request $request, Report $report): RedirectResponse
    {
        $data = $request->validate([
            'action'          => ['required', 'in:resolve,dismiss'],
            'admin_note'      => ['required', 'string', 'min:5', 'max:500'],
            'suspend_listing' => ['nullable', 'boolean'],
        ], [
            'admin_note.required' => 'Tulis catatan tindak lanjut untuk pelapor.',
        ]);

        $report->update([
            'status'     => $data['action'] === 'resolve' ? 'resolved' : 'dismissed',
            'admin_note' => $data['admin_note'],
        ]);

        if ($data['action'] === 'resolve' && $request->boolean('suspend_listing')) {
            $report->listing->update(['status' => 'suspended', 'is_verified' => false, 'admin_note' => 'Ditangguhkan setelah laporan: ' . $data['admin_note']]);
        }

        $report->reporter->notify(new GeneralNotice(
            'Laporanmu sudah ditinjau',
            "Admin: {$data['admin_note']}",
            null,
            $data['action'] === 'resolve' ? 'mint' : 'lav'
        ));

        return back()->with('success', 'Laporan ditutup.');
    }
}
