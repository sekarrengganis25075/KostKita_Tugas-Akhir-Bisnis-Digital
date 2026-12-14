@extends('layouts.dash')
@section('title', 'Dashboard Pemilik')
@section('dash')
@php($max = max(1, $series->max('views')))
<div class="page-head"><div><span class="eyebrow">Halo, {{ strtok(auth()->user()->name, ' ') }} 👋</span><h1>Ringkasan kost</h1></div>
  <a class="btn btn-primary" href="{{ route('owner.listings.create') }}"><x-icon name="plus" :size="18"/> Tambah listing</a></div>

<div class="grid grid-4 mb-3">
  <div class="stat s-lav"><x-icon name="building" :size="28"/><small>Listing aktif</small><b>{{ $totals['active'] }}<span style="font-size:1rem">/{{ $limit }}</span></b><small>{{ $totals['listings'] }} total</small></div>
  <div class="stat s-sky"><x-icon name="eye" :size="28"/><small>Dilihat 14 hari</small><b>{{ $canSeeStats ? $totals['views'] : '—' }}</b><small>{{ $canSeeStats ? 'kunjungan halaman' : 'fitur Premium' }}</small></div>
  <div class="stat s-mint"><x-icon name="chat" :size="28"/><small>Klik hubungi</small><b>{{ $canSeeStats ? $totals['clicks'] : '—' }}</b><small>{{ $canSeeStats ? 'ke WhatsApp' : 'fitur Premium' }}</small></div>
  <div class="stat s-peach"><x-icon name="calendar" :size="28"/><small>Booking menunggu</small><b>{{ $totals['waiting'] }}</b><small>perlu konfirmasi</small></div>
</div>

<div class="card mb-3 {{ $canSeeStats ? '' : 'locked' }}">
  <div class="flex between items-center wrap gap-1"><h3 style="margin:0">Kunjungan & klik kontak (14 hari)</h3>
    <div class="legend"><span><i style="background:#B7A9FF"></i>Kunjungan</span><span><i style="background:#FFB997"></i>Klik hubungi</span></div></div>
  <div class="bars" role="img" aria-label="Grafik kunjungan 14 hari terakhir">
    @foreach($series as $d)
      <div class="bar-col" title="{{ \Carbon\Carbon::parse($d['date'])->translatedFormat('d M') }}: {{ $d['views'] }} kunjungan, {{ $d['clicks'] }} klik">
        <div class="flex" style="align-items:flex-end;gap:2px;height:100%;width:100%;justify-content:center">
          <div class="bar" style="height:{{ $canSeeStats ? max(3, round($d['views'] / $max * 100)) : rand(20, 90) }}%"></div>
          <div class="bar alt" style="height:{{ $canSeeStats ? max(3, round($d['clicks'] / $max * 100)) : rand(10, 50) }}%"></div>
        </div>
        <small>{{ \Carbon\Carbon::parse($d['date'])->format('d') }}</small>
      </div>
    @endforeach
  </div>
  @unless($canSeeStats)
    <div class="locked-msg"><div class="card" style="box-shadow:var(--shadow-lg)"><b>Statistik tersedia di paket Premium</b><p class="small muted mb-1">Lihat berapa mahasiswa membuka & menghubungi listingmu.</p><a class="btn btn-primary btn-sm" href="{{ route('owner.plans') }}">Upgrade paket</a></div></div>
  @endunless
</div>

<div class="card mb-3">
  <div class="flex between items-center mb-2"><h3 style="margin:0">Ketersediaan kamar</h3><span class="muted small">Ubah cepat — peminat favorit otomatis dikabari saat kamar kosong lagi</span></div>
  @if($listings->count())
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Kost</th><th>Status</th><th>Kamar kosong</th><th>Booking</th></tr></thead>
    <tbody>
    @foreach($listings as $l)
      <tr>
        <td><div class="flex items-center gap-1"><img class="thumb-sm" src="{{ $l->photos->first()?->url }}" alt=""><div><b>{{ $l->name }}</b><div class="muted small">@rupiah($l->price)/bln</div></div></div></td>
        <td><span class="chip chip-{{ ['active' => 'mint', 'pending' => 'butter', 'rejected' => 'rose', 'suspended' => 'rose'][$l->status] }}">{{ $l->status_label }}</span></td>
        <td>
          <form method="POST" action="{{ route('owner.listings.availability', $l) }}" class="inline-form">@csrf @method('PATCH')
            <input class="input" type="number" name="available_rooms" min="0" max="{{ $l->total_rooms }}" value="{{ $l->available_rooms }}" aria-label="Kamar kosong {{ $l->name }}"> <span class="muted small">/ {{ $l->total_rooms }}</span>
            <button class="btn btn-sm" type="submit">Simpan</button></form>
        </td>
        <td>{{ $l->bookings_count }}</td>
      </tr>
    @endforeach
    </tbody></table></div>
  @else
    <div class="empty"><div class="big">🏠</div><p class="muted">Belum ada listing. Tambahkan kost pertamamu, gratis!</p><a class="btn btn-primary" href="{{ route('owner.listings.create') }}">Tambah listing</a></div>
  @endif
</div>

<div class="card">
  <div class="flex between items-center mb-2"><h3 style="margin:0">Booking terbaru</h3><a href="{{ route('owner.bookings.index') }}" class="small">Lihat semua →</a></div>
  @forelse($recent as $b)
    <div class="flex between items-center wrap gap-1" style="padding:.7rem 0;border-top:1px solid var(--line)">
      <div><b>{{ $b->student->name }}</b> <span class="muted small">· {{ $b->listing->name }} · masuk {{ $b->check_in->translatedFormat('d M') }}</span></div>
      <span class="chip chip-{{ $b->status_tone }}">{{ $b->status_label }}</span>
    </div>
  @empty<p class="muted mb-0">Belum ada booking.</p>@endforelse
</div>
@endsection
