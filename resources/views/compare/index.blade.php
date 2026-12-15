@extends('layouts.app')
@section('title', 'Bandingkan Kost')

@section('content')
<div class="container section" style="padding-top:2rem">
  <div class="page-head">
    <div><span class="eyebrow">Perbandingan</span><h1>Bandingkan hingga {{ config('kostkita.max_compare') }} kost</h1></div>
    @if($listings->count())
      <form method="POST" action="{{ route('compare.clear') }}" data-confirm="Kosongkan daftar perbandingan?">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm" type="submit"><x-icon name="trash" :size="16"/> Kosongkan</button></form>
    @endif
  </div>

  @if($listings->isEmpty())
    <div class="card empty">
      <div class="big">⚖️</div>
      <h2>Belum ada kost yang dibandingkan</h2>
      <p class="muted">Tekan ikon <b>bandingkan</b> pada kartu kost untuk menambahkannya ke sini.</p>
      <a class="btn btn-primary" href="{{ route('listings.index') }}">Cari kost</a>
    </div>
  @else
    <form method="GET" class="flex items-center gap-1 mb-2 wrap">
      <label class="small muted" for="cmp-campus">Hitung jarak ke</label>
      <select class="select" id="cmp-campus" name="campus_id" style="width:auto" onchange="this.form.submit()">
        <option value="">— Pilih kampus —</option>
        @foreach($campuses as $c)<option value="{{ $c->id }}" @selected($campus?->id === $c->id)>{{ $c->short_name }} — {{ $c->city }}</option>@endforeach
      </select>
    </form>

    <div class="cmp-wrap">
      <table class="cmp">
        <thead>
          <tr>
            <th></th>
            @foreach($listings as $l)
              <th style="min-width:230px">
                <a href="{{ route('listings.show', $l) }}"><img src="{{ $l->photos->first()?->url }}" alt="" style="border-radius:14px;aspect-ratio:4/3;object-fit:cover;width:100%;margin-bottom:.6rem"></a>
                <a href="{{ route('listings.show', $l) }}" style="font-family:var(--display);font-size:1.05rem;color:var(--ink)">{{ $l->name }}</a>
                <div class="mt-1">
                  <form method="POST" action="{{ route('compare.toggle', $l) }}">@csrf<button class="link-btn small" type="submit">Hapus</button></form>
                </div>
              </th>
            @endforeach
            @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)
              <th style="min-width:200px;vertical-align:middle;text-align:center" class="muted"><a class="btn btn-ghost btn-sm" href="{{ route('listings.index') }}"><x-icon name="plus" :size="16"/> Tambah kost</a></th>
            @endfor
          </tr>
        </thead>
        <tbody>
          <tr><th>Harga / bulan</th>@foreach($listings as $l)<td class="{{ $cheapest !== null && $l->price == $cheapest ? 'best' : '' }}"><b class="price">@rupiah($l->price)</b>@if($l->is_sharing)<div class="small muted">per orang</div>@endif</td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
          <tr><th>Jarak ke {{ $campus?->short_name ?? 'kampus' }}</th>@foreach($listings as $l)<td class="{{ $nearest !== null && $l->distance_km !== null && abs($l->distance_km - $nearest) < 0.0001 ? 'best' : '' }}">{{ $campus ? \App\Support\Format::distance($l->distance_km) : 'Pilih kampus' }}</td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
          <tr><th>Ketersediaan</th>@foreach($listings as $l)<td><span class="chip chip-{{ ['full' => 'rose', 'limited' => 'butter', 'available' => 'mint'][$l->availability] }}">{{ $l->availability_label }}</span></td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
          <tr><th>Tipe</th>@foreach($listings as $l)<td>{{ $l->type_label }}</td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
          <tr><th>Ukuran kamar</th>@foreach($listings as $l)<td>{{ $l->room_size ? $l->room_size . ' m' : '-' }}</td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
          <tr><th>Bisa berdua</th>@foreach($listings as $l)<td>{{ $l->is_sharing ? 'Bisa (kamar ' . \App\Support\Format::rupiah($l->room_total) . '/bln)' : 'Tidak' }}</td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
          <tr><th>Rating</th>@foreach($listings as $l)<td>@if($l->reviews_count)<span class="rating"><x-icon name="star" :size="15"/> {{ number_format($l->reviews_avg_rating, 1) }}</span> <span class="muted small">({{ $l->reviews_count }})</span>@else<span class="muted">Belum ada</span>@endif</td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
          <tr><th>Verifikasi</th>@foreach($listings as $l)<td>@if($l->is_verified)<span class="chip chip-mint"><x-icon name="shield" :size="14"/> Terverifikasi</span>@else<span class="muted">Belum</span>@endif</td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
          <tr><th>Deposit</th>@foreach($listings as $l)<td>{{ $l->deposit ? \App\Support\Format::rupiah($l->deposit) : 'Tidak ada' }}</td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
          <tr><th>Listrik</th>@foreach($listings as $l)<td>{{ $l->electricity_fee ? \App\Support\Format::rupiah($l->electricity_fee) . '/bln' : 'Termasuk' }}</td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
          <tr><th>Air</th>@foreach($listings as $l)<td>{{ $l->water_fee ? \App\Support\Format::rupiah($l->water_fee) . '/bln' : 'Termasuk' }}</td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
          @foreach($allFacilities as $f)
            <tr><th>{{ $f->icon }} {{ $f->name }}</th>@foreach($listings as $l)<td>@if($l->facilities->contains('id', $f->id))<span class="yes">✓ Ada</span>@else<span class="no">— Tidak</span>@endif</td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
          @endforeach
          <tr><th>Aturan</th>@foreach($listings as $l)<td class="small">@if(count($l->rules_list))<ul class="rules">@foreach($l->rules_list as $r)<li>{{ $r }}</li>@endforeach</ul>@else-@endif</td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
          <tr><th></th>@foreach($listings as $l)<td><a class="btn btn-primary btn-sm" href="{{ route('listings.show', $l) }}">Lihat detail</a></td>@endforeach @for($i = $listings->count(); $i < config('kostkita.max_compare'); $i++)<td></td>@endfor</tr>
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
