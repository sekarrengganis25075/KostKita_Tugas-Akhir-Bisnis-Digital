@extends('layouts.dash')
@section('title', 'Verifikasi Listing')
@section('dash')
<div class="page-head"><div><span class="eyebrow">Moderasi</span><h1>Verifikasi listing</h1></div></div>
<div class="tabs">
  <a class="tab {{ ! $status ? 'active' : '' }}" href="{{ route('admin.listings.index') }}">Semua</a>
  @foreach(['pending' => 'Menunggu', 'active' => 'Aktif', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan'] as $k => $l)
    <a class="tab {{ $status === $k ? 'active' : '' }}" href="{{ route('admin.listings.index', ['status' => $k]) }}">{{ $l }} ({{ $counts[$k] ?? 0 }})</a>
  @endforeach
</div>
<form method="GET" class="flex gap-1 mb-2"><input type="hidden" name="status" value="{{ $status }}">
  <input class="input" name="q" value="{{ $q }}" placeholder="Cari nama atau alamat…" aria-label="Cari listing" style="max-width:340px"><button class="btn" type="submit"><x-icon name="search" :size="17"/> Cari</button></form>

@forelse($listings as $l)
  <div class="card mb-2">
    <div class="flex gap-2 wrap">
      <img src="{{ $l->photos->first()?->url }}" alt="" style="width:180px;aspect-ratio:4/3;object-fit:cover;border-radius:14px;background:var(--lav)">
      <div style="flex:1;min-width:260px">
        <div class="flex gap-1 wrap mb-1">
          <span class="chip chip-{{ ['active' => 'mint', 'pending' => 'butter', 'rejected' => 'rose', 'suspended' => 'rose'][$l->status] }}">{{ $l->status_label }}</span>
          @if($l->is_verified)<span class="chip chip-mint"><x-icon name="shield" :size="13"/> Terverifikasi</span>@endif
        </div>
        <h3 style="margin-bottom:.1rem">{{ $l->name }}</h3>
        <div class="muted small">{{ $l->address }}, {{ $l->city }} · @rupiah($l->price)/bln · {{ $l->photos->count() }} foto</div>
        <div class="muted small">Pemilik: {{ $l->owner->name }} ({{ $l->owner->email }})</div>
        @if($l->admin_note)<div class="small mt-1"><b>Catatan:</b> {{ $l->admin_note }}</div>@endif

        <div class="flex gap-1 wrap mt-2 items-center">
          <a class="btn btn-sm btn-ghost" href="{{ route('listings.show', $l) }}" target="_blank" rel="noopener"><x-icon name="eye" :size="15"/> Periksa</a>
          @if(in_array($l->status, ['pending', 'rejected', 'suspended']))
            <form method="POST" action="{{ route('admin.listings.verify', $l) }}">@csrf<button class="btn btn-sm btn-mint" type="submit"><x-icon name="check" :size="15"/> Verifikasi & tayangkan</button></form>
          @endif
          @if($l->status === 'suspended')
            <form method="POST" action="{{ route('admin.listings.reactivate', $l) }}">@csrf<button class="btn btn-sm" type="submit">Aktifkan tanpa lencana</button></form>
          @endif
        </div>

        @if(in_array($l->status, ['pending', 'active']))
        <form method="POST" action="{{ route('admin.listings.' . ($l->status === 'pending' ? 'reject' : 'suspend'), $l) }}" class="flex gap-1 mt-1 wrap items-center">
          @csrf
          <input class="input @error('admin_note') is-invalid @enderror" name="admin_note" placeholder="Alasan {{ $l->status === 'pending' ? 'penolakan' : 'penangguhan' }} (wajib)" style="flex:1;min-width:200px" aria-label="Alasan">
          <button class="btn btn-sm btn-rose" type="submit">{{ $l->status === 'pending' ? 'Tolak' : 'Tangguhkan' }}</button>
        </form>
        @endif
      </div>
    </div>
  </div>
@empty
  <div class="card empty"><div class="big">✨</div><h2>Tidak ada listing</h2><p class="muted">Tidak ada listing dengan filter ini.</p></div>
@endforelse
@error('admin_note')<div class="flash flash-error">{{ $message }}</div>@enderror
{{ $listings->links() }}
@endsection
