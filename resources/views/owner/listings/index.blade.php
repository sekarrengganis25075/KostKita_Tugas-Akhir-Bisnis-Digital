@extends('layouts.dash')
@section('title', 'Listing Saya')
@section('dash')
<div class="page-head"><div><span class="eyebrow">{{ $listings->count() }} dari {{ $limit }} listing terpakai</span><h1>Listing saya</h1></div>
  <a class="btn btn-primary" href="{{ route('owner.listings.create') }}"><x-icon name="plus" :size="18"/> Tambah listing</a></div>

@forelse($listings as $l)
  <div class="card mb-2">
    <div class="flex gap-2 wrap">
      <img src="{{ $l->photos->first()?->url }}" alt="" style="width:200px;aspect-ratio:4/3;object-fit:cover;border-radius:16px;background:var(--lav)">
      <div style="flex:1;min-width:240px">
        <div class="flex gap-1 wrap mb-1">
          <span class="chip chip-{{ ['active' => 'mint', 'pending' => 'butter', 'rejected' => 'rose', 'suspended' => 'rose'][$l->status] }}">{{ $l->status_label }}</span>
          @if($l->is_verified)<span class="chip chip-mint"><x-icon name="shield" :size="13"/> Terverifikasi</span>@endif
          <span class="chip chip-lav">{{ $l->type_label }}</span>
        </div>
        <h3 style="margin-bottom:.2rem">{{ $l->name }}</h3>
        <div class="muted small">{{ $l->address }}, {{ $l->city }}</div>
        <div class="mt-1"><span class="price">@rupiah($l->price)</span><small class="muted">/bln</small> · {{ $l->available_rooms }}/{{ $l->total_rooms }} kamar kosong · {{ $l->bookings_count }} booking</div>
        @if($l->admin_note && in_array($l->status, ['rejected', 'suspended']))
          <div class="alert-box alert-rose mt-1"><x-icon name="alert" :size="18"/><div><b>Catatan admin:</b> {{ $l->admin_note }}<br><span class="small">Perbaiki lalu simpan — listing akan diajukan ulang.</span></div></div>
        @elseif($l->status === 'pending')
          <div class="alert-box alert-butter mt-1"><x-icon name="calendar" :size="18"/> Menunggu verifikasi admin (biasanya 1×24 jam).</div>
        @endif
        <div class="flex gap-1 wrap mt-2">
          <a class="btn btn-sm" href="{{ route('listings.show', $l) }}"><x-icon name="eye" :size="15"/> {{ $l->status === 'active' ? 'Lihat' : 'Pratinjau' }}</a>
          <a class="btn btn-sm btn-peach" href="{{ route('owner.listings.edit', $l) }}"><x-icon name="edit" :size="15"/> Ubah</a>
          <form method="POST" action="{{ route('owner.listings.destroy', $l) }}" data-confirm="Hapus listing &quot;{{ $l->name }}&quot; beserta semua fotonya?">@csrf @method('DELETE')
            <button class="btn btn-sm btn-rose" type="submit"><x-icon name="trash" :size="15"/> Hapus</button></form>
        </div>
      </div>
    </div>
  </div>
@empty
  <div class="card empty"><div class="big">🏠</div><h2>Belum ada listing</h2><p class="muted">Tambahkan kost pertamamu. Isi form seragam supaya mahasiswa mudah membandingkan.</p><a class="btn btn-primary" href="{{ route('owner.listings.create') }}">Tambah listing</a></div>
@endforelse

@if($listings->count() >= $limit)
  <div class="alert-box alert-sky"><x-icon name="crown" :size="20"/><div>Batas {{ $limit }} listing tercapai. <a href="{{ route('owner.plans') }}">Upgrade paket</a> untuk menambah listing.</div></div>
@endif
@endsection
