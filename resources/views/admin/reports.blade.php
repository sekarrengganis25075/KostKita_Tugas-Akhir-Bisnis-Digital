@extends('layouts.dash')
@section('title', 'Laporan')
@section('dash')
<div class="page-head"><div><span class="eyebrow">Pencegahan fraud</span><h1>Laporan & komplain</h1></div></div>
<div class="tabs">
  @foreach(['open' => 'Terbuka', 'resolved' => 'Selesai', 'dismissed' => 'Ditolak'] as $k => $l)<a class="tab {{ $status === $k ? 'active' : '' }}" href="{{ route('admin.reports.index', ['status' => $k]) }}">{{ $l }}</a>@endforeach
</div>
@forelse($reports as $r)
  <div class="card mb-2">
    <div class="flex between wrap gap-1">
      <div>
        <span class="chip chip-{{ $r->booking_id ? 'peach' : 'butter' }}">{{ $r->booking_id ? 'Komplain booking ' . $r->booking?->code : 'Laporan listing' }}</span>
        <span class="chip chip-gray">{{ $r->reason_label }}</span>
      </div>
      <div class="flex gap-1 items-center wrap">
        @if($r->status === 'open')
          @if($r->is_overdue)<span class="chip chip-rose" title="Batas respons {{ config('kostkita.report_response_hours') }} jam"><x-icon name="alert" :size="14"/> Terlambat {{ abs($r->hours_left) }} jam</span>
          @else<span class="chip chip-{{ $r->hours_left <= 6 ? 'butter' : 'mint' }}">Sisa {{ max(0, $r->hours_left) }} jam</span>@endif
        @endif
        <span class="muted small">{{ $r->created_at->diffForHumans() }}</span>
      </div>
    </div>
    <h3 class="mt-1" style="margin-bottom:.2rem"><a href="{{ route('listings.show', $r->listing) }}" target="_blank" rel="noopener">{{ $r->listing->name }}</a></h3>
    <div class="muted small">Pelapor: {{ $r->reporter->name }} · Pemilik: {{ $r->listing->owner->name }} · Status listing: {{ $r->listing->status_label }}</div>
    <p class="mt-1" style="background:var(--bg);padding:.8rem 1rem;border-radius:14px">{{ $r->detail }}</p>
    @if($r->status === 'open')
      <form method="POST" action="{{ route('admin.reports.update', $r) }}" novalidate>
        @csrf @method('PUT')
        <div class="field"><label for="n{{ $r->id }}">Catatan tindak lanjut (dikirim ke pelapor)</label>
          <input class="input" id="n{{ $r->id }}" name="admin_note" maxlength="500" placeholder="mis. Sudah dikonfirmasi ke pemilik, harga diperbarui."></div>
        <label class="check mb-2"><input type="checkbox" name="suspend_listing" value="1"> Tangguhkan listing ini juga</label>
        <div class="flex gap-1">
          <button class="btn btn-mint btn-sm" type="submit" name="action" value="resolve"><x-icon name="check" :size="15"/> Tandai selesai</button>
          <button class="btn btn-ghost btn-sm" type="submit" name="action" value="dismiss">Tolak laporan</button>
        </div>
      </form>
    @else
      <div class="small"><b>Catatan admin:</b> {{ $r->admin_note }}</div>
    @endif
  </div>
@empty
  <div class="card empty"><div class="big">🌿</div><h2>Tidak ada laporan</h2><p class="muted">Semuanya tenang di kategori ini.</p></div>
@endforelse
{{ $reports->links() }}
@error('admin_note')<div class="flash flash-error">{{ $message }}</div>@enderror
@endsection
