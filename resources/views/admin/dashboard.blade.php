@extends('layouts.dash')
@section('title', 'Panel Admin')
@section('dash')
@php($max = max(1, $series->max('count')))
<div class="page-head"><div><span class="eyebrow">Admin</span><h1>Ringkasan platform</h1></div></div>

<div class="grid grid-4 mb-3">
  <div class="stat s-lav"><x-icon name="users" :size="28"/><small>Pengguna</small><b>{{ $users['student'] + $users['owner'] }}</b><small>{{ $users['student'] }} mahasiswa · {{ $users['owner'] }} pemilik</small></div>
  <div class="stat s-mint"><x-icon name="building" :size="28"/><small>Listing aktif</small><b>{{ $listings['active'] }}</b><small>{{ $listings['total'] }} total</small></div>
  <div class="stat s-butter"><x-icon name="shield" :size="28"/><small>Menunggu verifikasi</small><b>{{ $listings['pending'] }}</b><small><a href="{{ route('admin.listings.index', ['status' => 'pending']) }}">Tinjau sekarang →</a></small></div>
  <div class="stat s-rose"><x-icon name="flag" :size="28"/><small>Laporan terbuka</small><b>{{ $openReports }}</b><small>@if($overdueReports)<b style="color:#C23B5C">{{ $overdueReports }} terlambat &gt; 24 jam</b> · @endif<a href="{{ route('admin.reports.index') }}">Buka laporan →</a></small></div>
</div>

<div class="grid grid-4 mb-3">
  <div class="stat s-lav"><x-icon name="wallet" :size="28"/><small>Siap dicairkan ke pemilik</small><b>@rupiah($duePayouts['amount'])</b><small>{{ $duePayouts['count'] }} pencairan · <a href="{{ route('admin.payouts.index') }}">Proses →</a></small></div>
  <div class="stat s-sky"><x-icon name="calendar" :size="28"/><small>Total booking</small><b>{{ $bookings['total'] }}</b><small>GMV DP @rupiah($bookings['gmv'])</small></div>
  <div class="stat s-peach"><x-icon name="crown" :size="28"/><small>Pendapatan langganan</small><b>@rupiah($revenue['subscriptions'])</b><small>Premium & Verified Plus</small></div>
  <div class="stat s-mint"><x-icon name="wallet" :size="28"/><small>Komisi booking (5%)</small><b>@rupiah($revenue['commission'])</b><small>dari booking terkonfirmasi</small></div>
</div>

<div class="grid" style="grid-template-columns:1.2fr 1fr;align-items:start">
  <div class="card">
    <h3>Booking dibuat (14 hari)</h3>
    <div class="bars" role="img" aria-label="Grafik booking 14 hari">
      @foreach($series as $d)
        <div class="bar-col" title="{{ \Carbon\Carbon::parse($d['date'])->translatedFormat('d M') }}: {{ $d['count'] }} booking">
          <div class="bar" style="height:{{ max(3, round($d['count'] / $max * 100)) }}%"></div><small>{{ \Carbon\Carbon::parse($d['date'])->format('d') }}</small>
        </div>
      @endforeach
    </div>
  </div>
  <div class="card">
    <div class="flex between items-center mb-1"><h3 style="margin:0">Antrean verifikasi</h3><a class="small" href="{{ route('admin.listings.index', ['status' => 'pending']) }}">Semua →</a></div>
    @forelse($queue as $l)
      <div class="flex items-center gap-1" style="padding:.6rem 0;border-top:1px solid var(--line)">
        <img class="thumb-sm" src="{{ $l->photos->first()?->url }}" alt="">
        <div style="flex:1"><b>{{ $l->name }}</b><div class="muted small">{{ $l->owner->name }} · {{ $l->created_at->diffForHumans() }}</div></div>
      </div>
    @empty<p class="muted mb-0">Semua listing sudah ditinjau. 🎉</p>@endforelse
  </div>
</div>
@endsection
