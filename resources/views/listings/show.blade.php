@extends('layouts.app')
@section('title', $listing->name)
@section('description', \Illuminate\Support\Str::limit($listing->description, 150))

@push('head')
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
@php
  $user = auth()->user();
  $isStudent = $user && $user->isStudent();
  $avTone = ['full' => 'rose', 'limited' => 'butter', 'available' => 'mint'][$listing->availability];
  $q = app(\App\Services\BookingService::class)->quote($listing->price);
@endphp
<div class="container">
  <div class="crumbs"><a href="{{ route('home') }}">Beranda</a> / <a href="{{ route('listings.index') }}">Cari kost</a> / {{ $listing->name }}</div>

  @if($listing->status !== 'active')
    <div class="alert-box alert-{{ $listing->status === 'pending' ? 'butter' : 'rose' }} mb-2">
      <x-icon name="alert" :size="20"/>
      <div>Pratinjau — listing ini berstatus <b>{{ $listing->status_label }}</b> dan belum tampil untuk publik.
        @if($listing->admin_note)<br>Catatan admin: {{ $listing->admin_note }}@endif</div>
    </div>
  @endif

  <div class="detail-grid">
    <div>
      <div class="gallery">
        <div class="gallery-main">
          @if($listing->photos->count())<img id="gallery-main" src="{{ $listing->photos->first()->url }}" alt="Foto utama {{ $listing->name }}">
          @else<div class="cover-fallback" style="aspect-ratio:16/10">🏠</div>@endif
        </div>
        @if($listing->photos->count() > 1)
          <div class="thumbs">
            @foreach($listing->photos as $i => $p)
              <button type="button" class="thumb {{ $i === 0 ? 'active' : '' }}" data-thumb="{{ $p->url }}" aria-label="Lihat foto {{ $i + 1 }}"><img src="{{ $p->url }}" alt="" loading="lazy"></button>
            @endforeach
          </div>
        @endif
      </div>

      <div class="mt-3">
        <div class="flex gap-1 wrap mb-1">
          <span class="chip chip-{{ ['putra' => 'sky', 'putri' => 'rose', 'campur' => 'lav'][$listing->type] }}">Kost {{ $listing->type_label }}</span>
          @if($listing->is_verified)<span class="chip chip-mint"><x-icon name="shield" :size="14"/> Terverifikasi admin</span>@else<span class="chip chip-gray">Belum terverifikasi</span>@endif
          @if($listing->badge_plan)<span class="chip chip-butter"><x-icon name="crown" :size="14"/> {{ $listing->badge_plan }}</span>@endif
          <span class="chip chip-{{ $avTone }}">{{ $listing->availability_label }}</span>
        </div>
        <h1 style="font-size:clamp(1.7rem,3.4vw,2.5rem)">{{ $listing->name }}</h1>
        <div class="meta" style="font-size:.95rem">
          <span><x-icon name="pin" :size="17"/> {{ $listing->address }}, {{ $listing->city }}</span>
          @if($ratingAvg)<span class="rating"><x-icon name="star" :size="16"/> {{ $ratingAvg }} <span class="muted">({{ $ratingCount }} ulasan)</span></span>@endif
          @if($listing->room_size)<span><x-icon name="bed" :size="17"/> Kamar {{ $listing->room_size }} m</span>@endif
          <span><x-icon name="users" :size="17"/> {{ $listing->total_rooms }} kamar total</span>
          @if($listing->max_occupants >= 2)<span class="chip chip-peach"><x-icon name="users" :size="14"/> Bisa berdua · @rupiah($listing->price)/orang</span>@endif
        </div>
      </div>

      @if($listing->is_verified)
        <p class="small muted mt-2 mb-0"><x-icon name="shield" :size="14"/> Terverifikasi = admin KostKita sudah memeriksa foto, harga, fasilitas, dan lokasi. Tetap survei dulu sebelum bayar penuh.</p>
      @else
        <p class="small muted mt-2 mb-0"><x-icon name="shield" :size="14"/> Listing ini belum diperiksa admin. Hati-hati, tanyakan detail lewat chat dan survei dulu.</p>
      @endif

      <div class="card mt-3">
        <h3>Tentang kost ini</h3>
        <p style="margin:0;white-space:pre-line">{{ $listing->description }}</p>
      </div>

      <div class="card mt-3">
        <h3>Fasilitas</h3>
        @if($listing->facilities->count())
          <div class="fac-grid">@foreach($listing->facilities as $f)<div class="fac-item"><span style="font-size:1.2rem">{{ $f->icon }}</span> {{ $f->name }}</div>@endforeach</div>
        @else<p class="muted" style="margin:0">Pemilik belum mencantumkan fasilitas.</p>@endif
      </div>

      <div class="grid grid-2 mt-3">
        <div class="card">
          <h3>Biaya tambahan</h3>
          <table class="cost-table">
            <tr><td>Deposit (sekali bayar)</td><td>{{ $listing->deposit ? \App\Support\Format::rupiah($listing->deposit) : 'Tidak ada' }}</td></tr>
            <tr><td>Listrik / bulan</td><td>{{ $listing->electricity_fee ? \App\Support\Format::rupiah($listing->electricity_fee) : 'Sudah termasuk' }}</td></tr>
            <tr><td>Air / bulan</td><td>{{ $listing->water_fee ? \App\Support\Format::rupiah($listing->water_fee) : 'Sudah termasuk' }}</td></tr>
          </table>
          @if($listing->other_costs)<p class="small muted mt-1" style="margin-bottom:0">{{ $listing->other_costs }}</p>@endif
        </div>
        <div class="card">
          <h3>Aturan kost</h3>
          @if(count($listing->rules_list))<ul class="rules">@foreach($listing->rules_list as $r)<li>{{ $r }}</li>@endforeach</ul>
          @else<p class="muted" style="margin:0">Belum ada aturan khusus.</p>@endif
        </div>
      </div>

      <div class="card mt-3">
        <h3>Lokasi</h3>
        <div id="map" data-lat="{{ $listing->latitude }}" data-lng="{{ $listing->longitude }}" data-name="{{ $listing->name }}" aria-label="Peta lokasi"></div>
        @if($nearby->count())
          <div class="flex gap-1 wrap mt-2">
            @foreach($nearby as $row)<span class="chip chip-sky chip-lg"><x-icon name="ruler" :size="15"/> @distance($row['km']) ke {{ $row['campus']->short_name }}</span>@endforeach
          </div>
          <div class="hint">Jarak garis lurus; waktu tempuh sebenarnya bisa berbeda.</div>
        @endif
        <p class="mt-1 mb-0"><a href="https://www.google.com/maps/search/?api=1&query={{ $listing->latitude }},{{ $listing->longitude }}" target="_blank" rel="noopener">Buka di Google Maps ↗</a></p>
      </div>

      <div class="card mt-3" id="ulasan">
        <div class="flex between items-center wrap gap-1 mb-2"><h3 style="margin:0">Ulasan penghuni</h3>
          @if($ratingAvg)<span class="rating" style="font-size:1.2rem"><x-icon name="star" :size="20"/> {{ $ratingAvg }}<span class="muted small"> / 5 · {{ $ratingCount }} ulasan</span></span>@endif</div>
        @if($ratingCount)
          <div style="display:grid;gap:.3rem;max-width:380px;margin-bottom:1rem">
            @foreach([5,4,3,2,1] as $s)
              @php($c = $breakdown[$s] ?? 0)
              <div class="bar-row"><span style="width:1.4rem">{{ $s }}★</span><div class="bar-track"><div class="bar-fill" style="width:{{ $ratingCount ? round($c / $ratingCount * 100) : 0 }}%"></div></div><span class="muted" style="width:1.6rem;text-align:right">{{ $c }}</span></div>
            @endforeach
          </div>
        @endif
        @forelse($reviews as $r)
          <div class="review">
            <div class="flex between items-center"><b>{{ $r->author->name }}</b><span class="muted small">{{ $r->created_at->translatedFormat('d M Y') }}</span></div>
            <div class="stars" aria-label="Rating {{ $r->rating }} dari 5">@for($i = 1; $i <= 5; $i++)<x-icon name="star" :size="15" style="{{ $i <= $r->rating ? 'fill:currentColor' : 'opacity:.25' }}"/>@endfor</div>
            <p style="margin:.3rem 0 0">{{ $r->comment }}</p>
            @if($user && ($user->id === $r->user_id || $user->isAdmin()))
              <form method="POST" action="{{ route('reviews.destroy', $r) }}" data-confirm="Hapus ulasan ini?" style="display:inline">@csrf @method('DELETE')<button class="link-btn small" type="submit">Hapus</button></form>
            @endif
          </div>
        @empty
          <p class="muted" style="margin:0">Belum ada ulasan. Ulasan hanya bisa ditulis oleh penghuni dengan booking terkonfirmasi.</p>
        @endforelse

        @if($canReview)
          <form method="POST" action="{{ route('reviews.store', $listing) }}" class="mt-3 card card-flat" novalidate>
            @csrf
            <h3>{{ $myReview ? 'Ubah ulasanmu' : 'Tulis ulasan' }}</h3>
            <div class="field">
              <span class="label">Rating</span>
              <div class="star-input">
                @for($i = 5; $i >= 1; $i--)
                  <input type="radio" id="star{{ $i }}" name="rating" value="{{ $i }}" @checked((int) old('rating', $myReview->rating ?? 0) === $i)><label for="star{{ $i }}" title="{{ $i }} bintang">★</label>
                @endfor
              </div>
              @error('rating')<div class="error-text">{{ $message }}</div>@enderror
            </div>
            <div class="field"><label for="comment">Ulasan</label>
              <textarea class="textarea @error('comment') is-invalid @enderror" id="comment" name="comment" placeholder="Ceritakan kondisi kamar, keamanan, dan pemilik…">{{ old('comment', $myReview->comment ?? '') }}</textarea>
              @error('comment')<div class="error-text">{{ $message }}</div>@enderror</div>
            <button class="btn btn-primary" type="submit">Kirim ulasan</button>
          </form>
        @endif
      </div>

      @if($user && $user->id !== $listing->user_id && $listing->status === 'active')
        <details class="card card-flat mt-3">
          <summary style="cursor:pointer;font-weight:700"><x-icon name="flag" :size="17"/> Laporkan listing ini</summary>
          <form method="POST" action="{{ route('reports.store', $listing) }}" class="mt-2" novalidate>
            @csrf
            <div class="field"><label for="reason">Alasan</label>
              <select class="select" id="reason" name="reason">@foreach(\App\Models\Report::REASONS as $k => $l)<option value="{{ $k }}" @selected(old('reason') === $k)>{{ $l }}</option>@endforeach</select>
              @error('reason')<div class="error-text">{{ $message }}</div>@enderror</div>
            <div class="field"><label for="detail">Jelaskan</label>
              <textarea class="textarea @error('detail') is-invalid @enderror" id="detail" name="detail" placeholder="Apa yang tidak sesuai?">{{ old('detail') }}</textarea>
              @error('detail')<div class="error-text">{{ $message }}</div>@enderror</div>
            <button class="btn btn-rose btn-sm" type="submit">Kirim laporan</button>
          </form>
        </details>
      @endif
    </div>

    <aside class="side-sticky">
      <div class="card">
        <div class="price" style="font-size:1.9rem">@rupiah($listing->price)<small> {{ $listing->is_sharing ? '/ orang / bulan' : '/ bulan' }}</small></div>
        @if($listing->is_sharing)<div class="small muted">Kamar berdua: @rupiah($listing->room_total)/bulan, masing-masing bayar @rupiah($listing->price)</div>@endif
        <p class="muted small" style="margin:.2rem 0 1rem">Pencarian gratis. Tidak ada biaya tersembunyi.</p>

        <div class="flex gap-1 mb-2">
          <form method="POST" action="{{ route('compare.toggle', $listing) }}" style="flex:1">@csrf
            <button class="btn btn-block {{ $inCompare ? 'btn-primary' : 'btn-ghost' }}" type="submit"><x-icon name="columns" :size="18"/> {{ $inCompare ? 'Dibandingkan' : 'Bandingkan' }}</button></form>
          @if($isStudent)
            <form method="POST" action="{{ route('favorites.toggle', $listing) }}">@csrf
              <button class="btn {{ $isFavorite ? 'btn-rose' : 'btn-ghost' }}" type="submit" aria-label="{{ $isFavorite ? 'Hapus dari favorit' : 'Simpan ke favorit' }}"><x-icon :name="$isFavorite ? 'heart-fill' : 'heart'" :size="18"/></button></form>
          @endif
        </div>

        @if($listing->status === 'active')
          @guest
            <a class="btn btn-primary btn-block btn-lg" href="{{ route('login') }}">Masuk untuk menghubungi / booking</a>
          @else
            @if($isStudent)
              @if($myBooking && $myBooking->isActive())
                <a class="btn btn-mint btn-block btn-lg" href="{{ route('bookings.show', $myBooking) }}">Lihat booking saya ({{ $myBooking->status_label }})</a>
              @elseif($listing->available_rooms > 0)
                <a class="btn btn-primary btn-block btn-lg" href="{{ route('bookings.create', $listing) }}"><x-icon name="calendar" :size="19"/> Booking sekarang</a>
              @else
                <button class="btn btn-block btn-lg" disabled>Kamar penuh</button>
                <p class="small muted mt-1 mb-0">Simpan ke favorit untuk dikabari saat ada kamar kosong.</p>
              @endif
            @endif
            @if($isStudent && $listing->status === 'active')
              <a class="btn btn-ghost btn-block mt-1" href="{{ route('chat.start', $listing) }}"><x-icon name="chat" :size="18"/> Tanya pemilik</a>
            @endif
            @if($listing->user_id !== $user->id)
              <p class="small muted mt-1 mb-0"><x-icon name="chat" :size="15"/> Tanya-tanya lewat chat KostKita kapan saja. Nomor WhatsApp pemilik dibuka setelah booking kamu dikonfirmasi.</p>
            @endif
          @endguest
        @endif

        <hr style="border:0;border-top:1px solid var(--line);margin:1.2rem 0">
        <b class="small">Estimasi booking (DP)</b>
        <table class="cost-table mt-1">
          <tr><td>DP {{ config('kostkita.dp_percent') }}% sewa bulan pertama</td><td>@rupiah($q['dp'])</td></tr>
          <tr><td>Biaya layanan</td><td>@rupiah($q['fee'])</td></tr>
          <tr class="total"><td>Total dibayar di muka</td><td>@rupiah($q['total'])</td></tr>
        </table>
      </div>

      <div class="card card-flat">
        <div class="flex items-center gap-2">
          <div class="avatar" style="cursor:default">{{ $listing->owner->initials }}</div>
          <div><b>{{ $listing->owner->name }}</b><div class="muted small">Pemilik kost{{ $listing->is_verified ? ' · terverifikasi' : '' }}</div></div>
        </div>
        <p class="small muted mt-2 mb-0">Booking diteruskan ke pemilik dan wajib direspons dalam {{ config('kostkita.owner_response_hours') }} jam; jika tidak, dana kembali 100% otomatis.</p>
      </div>
    </aside>
  </div>

  @if($similar->count())
    <div class="section" style="padding-top:0">
      <h2>Kost lain di {{ $listing->city }}</h2>
      <div class="list-grid mt-2">@foreach($similar as $s)<x-listing-card :listing="$s" :show-distance="false"/>@endforeach</div>
    </div>
  @endif
</div>
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
@endpush
@endsection
