@props(['listing', 'showDistance' => true])
@php
  $isStudent = auth()->check() && auth()->user()->isStudent();
  $fav = in_array($listing->id, $favoriteIds ?? []);
  $cmp = in_array($listing->id, $compareIds ?? []);
  $cover = $listing->photos->first();
  $avTone = ['full' => 'rose', 'limited' => 'butter', 'available' => 'mint'][$listing->availability];
@endphp
<article class="lcard">
  <a class="lcard-cover" href="{{ route('listings.show', $listing) }}" tabindex="-1" aria-hidden="true">
    @if($cover)
      <img src="{{ $cover->url }}" alt="Foto {{ $listing->name }}" loading="lazy">
    @else
      <div class="cover-fallback">🏠</div>
    @endif
  </a>
  <div class="lcard-badges">
    <span class="gender gender-{{ $listing->type }}">{{ ['putra' => '♂ Kost Putra', 'putri' => '♀ Kost Putri', 'campur' => '⚥ Kost Campur'][$listing->type] }}</span>
    @if($listing->is_verified)<span class="chip chip-mint"><x-icon name="shield" :size="14"/> Terverifikasi</span>@endif
    @if($listing->badge_plan)<span class="chip chip-butter"><x-icon name="crown" :size="14"/> {{ $listing->badge_plan }}</span>@endif
  </div>
  <div class="lcard-actions">
    @if($isStudent)
      <form method="POST" action="{{ route('favorites.toggle', $listing) }}">@csrf
        <button class="round-btn {{ $fav ? 'on-heart' : '' }}" type="submit" title="{{ $fav ? 'Hapus dari favorit' : 'Simpan ke favorit' }}" aria-label="Favorit">
          <x-icon :name="$fav ? 'heart-fill' : 'heart'" :size="18"/>
        </button>
      </form>
    @endif
    <form method="POST" action="{{ route('compare.toggle', $listing) }}">@csrf
      <button class="round-btn {{ $cmp ? 'on' : '' }}" type="submit" title="{{ $cmp ? 'Hapus dari perbandingan' : 'Bandingkan' }}" aria-label="Bandingkan">
        <x-icon name="columns" :size="18"/>
      </button>
    </form>
  </div>
  <div class="lcard-body">
    <div class="flex between items-center gap-1">
      <span class="chip chip-{{ ['putra' => 'sky', 'putri' => 'rose', 'campur' => 'lav'][$listing->type] }}">{{ $listing->type_label }}</span>
      @if($listing->reviews_count ?? false)
        <span class="rating"><x-icon name="star" :size="15"/> {{ number_format($listing->reviews_avg_rating, 1) }} <span class="muted small">({{ $listing->reviews_count }})</span></span>
      @endif
    </div>
    <a class="lcard-title" href="{{ route('listings.show', $listing) }}">{{ $listing->name }}</a>
    <div class="meta">
      <span><x-icon name="pin" :size="15"/> {{ $listing->city }}</span>
      @if($showDistance && isset($listing->distance_km))<span><x-icon name="ruler" :size="15"/> @distance($listing->distance_km) ke kampus</span>@endif
      @if($listing->room_size)<span><x-icon name="bed" :size="15"/> {{ $listing->room_size }} m</span>@endif
      @if($listing->max_occupants >= 2)<span><x-icon name="users" :size="15"/> Bisa berdua · kamar @rupiah($listing->room_total)</span>@endif
    </div>
    <div class="fac-row">
      @foreach($listing->facilities->take(3) as $f)<span class="fac">{{ $f->icon }} {{ $f->name }}</span>@endforeach
      @if($listing->facilities->count() > 3)<span class="fac">+{{ $listing->facilities->count() - 3 }}</span>@endif
    </div>
    <div class="lcard-price">
      <div class="price">@rupiah($listing->price)<small>{{ $listing->price_unit }}</small></div>
      <span class="chip chip-sm chip-{{ $avTone }}">{{ $listing->availability_label }}</span>
    </div>
  </div>
</article>
