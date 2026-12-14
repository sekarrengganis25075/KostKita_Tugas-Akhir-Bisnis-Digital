@extends('layouts.app')
@section('title', 'Booking Saya')
@section('content')
<div class="container section" style="padding-top:2rem">
  <div class="page-head"><div><span class="eyebrow">Riwayat</span><h1>Booking saya</h1></div><a class="btn btn-primary" href="{{ route('listings.index') }}">Cari kost lain</a></div>
  @forelse($bookings as $b)
    <a href="{{ route('bookings.show', $b) }}" class="card mb-2 flex gap-2 items-center wrap" style="text-decoration:none;color:var(--ink)">
      <img class="thumb-sm" style="width:96px;height:72px" src="{{ $b->listing->photos->first()?->url }}" alt="">
      <div style="flex:1;min-width:200px">
        <b style="font-family:var(--display);font-size:1.1rem">{{ $b->listing->name }}</b>
        <div class="muted small">{{ $b->code }} · Masuk {{ $b->check_in->translatedFormat('d M Y') }} · {{ $b->duration_months }} bulan</div>
      </div>
      <div style="text-align:right"><div class="price" style="font-size:1.1rem">@rupiah($b->total_amount)</div><span class="chip chip-{{ $b->status_tone }}">{{ $b->status_label }}</span></div>
    </a>
  @empty
    <div class="card empty"><div class="big">🧳</div><h2>Belum ada booking</h2><p class="muted">Temukan kost yang pas lalu booking dengan DP kecil.</p><a class="btn btn-primary" href="{{ route('listings.index') }}">Cari kost</a></div>
  @endforelse
</div>
@endsection
