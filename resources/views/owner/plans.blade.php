@extends('layouts.dash')
@section('title', 'Paket Langganan')
@section('dash')
<div class="page-head"><div><span class="eyebrow">Paket aktif: {{ $plans[$current]['label'] }}</span><h1>Paket langganan</h1></div></div>
@if($expires && $current !== 'free')<div class="alert-box alert-mint mb-2"><x-icon name="crown" :size="20"/> Paket {{ $plans[$current]['label'] }} aktif sampai <b>{{ $expires->translatedFormat('d F Y') }}</b>.</div>@endif
<div class="alert-box alert-sky mb-3"><x-icon name="alert" :size="20"/> Pembayaran langganan masih simulasi (sandbox): paket langsung aktif tanpa transaksi uang sungguhan.</div>

<div class="grid grid-3">
@foreach($plans as $key => $p)
  <div class="card plan {{ $key === 'premium' ? 'featured' : '' }}">
    @if($current === $key)<span class="chip chip-mint ribbon">Paket kamu</span>@endif
    <h3>{{ $p['label'] }}</h3>
    <div class="p">@rupiah($p['price'])<small class="muted" style="font-size:.9rem;font-family:var(--font)">{{ $p['price'] ? '/30 hari' : '' }}</small></div>
    <ul>@foreach($p['features'] as $f)<li><x-icon name="check" :size="17"/> {{ $f }}</li>@endforeach</ul>
    @if($key !== 'free')
      <form method="POST" action="{{ route('owner.plans.subscribe') }}">@csrf
        <input type="hidden" name="plan" value="{{ $key }}">
        <div class="field"><label for="pm-{{ $key }}">Metode bayar</label>
          <select class="select" id="pm-{{ $key }}" name="payment_method">@foreach(collect(config('kostkita.payment_methods'))->groupBy('grup') as $grup => $items)<optgroup label="{{ $grup }}">@foreach($items as $k => $m)<option value="{{ $k }}" @selected($k === 'qris')>{{ $m['nama'] }}</option>@endforeach</optgroup>@endforeach</select></div>
        <button class="btn {{ $key === 'premium' ? 'btn-primary' : 'btn-peach' }} btn-block" type="submit">{{ $current === $key ? 'Perpanjang 30 hari' : 'Pilih ' . $p['label'] }}</button>
      </form>
    @else
      <button class="btn btn-block" disabled>Selalu tersedia</button>
    @endif
  </div>
@endforeach
</div>

@if($history->count())
<div class="card mt-3"><h3>Riwayat pembayaran</h3>
  <div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Paket</th><th>Nominal</th><th>Metode</th><th>Berlaku sampai</th></tr></thead><tbody>
    @foreach($history as $h)<tr><td>{{ $h->created_at->translatedFormat('d M Y') }}</td><td>{{ $plans[$h->plan]['label'] ?? $h->plan }}</td><td>@rupiah($h->amount)</td><td>{{ config('kostkita.payment_methods.' . $h->payment_method . '.nama', strtoupper($h->payment_method)) }}</td><td>{{ $h->ends_at->translatedFormat('d M Y') }}</td></tr>@endforeach
  </tbody></table></div></div>
@endif
@endsection
