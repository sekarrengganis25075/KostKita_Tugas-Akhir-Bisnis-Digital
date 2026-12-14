@extends('layouts.app')
@section('title', 'Cari Kost')

@section('content')
<div class="container search-layout">
  <aside class="filters">
    <button class="btn btn-ghost btn-block filter-toggle mb-2" id="filter-toggle" type="button"><x-icon name="sliders" :size="18"/> Filter & urutkan</button>
    <form class="card filters-panel closed" id="filters-panel" method="GET" action="{{ route('listings.index') }}">
      <h3>Filter pencarian</h3>

      <div class="filter-group">
        <label class="label" for="q">Kata kunci</label>
        <input class="input" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama, alamat, daerah…">
      </div>

      <div class="filter-group">
        <label class="label" for="campus_id">Kampus tujuan</label>
        <select class="select" id="campus_id" name="campus_id">
          <option value="">Semua kampus</option>
          @foreach($campuses as $c)<option value="{{ $c->id }}" @selected(($filters['campus_id'] ?? null) == $c->id)>{{ $c->short_name }} — {{ $c->city }}</option>@endforeach
        </select>
        <label class="label mt-1" for="max_distance">Jarak maksimal (km)</label>
        <input class="input" type="number" step="0.5" min="0" max="100" id="max_distance" name="max_distance" value="{{ $filters['max_distance'] ?? '' }}" placeholder="mis. 2">
        <div class="hint">Jarak garis lurus, butuh kampus dipilih.</div>
        @error('max_distance')<div class="error-text">{{ $message }}</div>@enderror
      </div>

      <div class="filter-group">
        <span class="label">Harga per bulan</span>
        <div class="row row-2">
          <input class="input" type="number" min="0" step="50000" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="Min" aria-label="Harga minimum">
          <input class="input" type="number" min="0" step="50000" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="Maks" aria-label="Harga maksimum">
        </div>
        @error('min_price')<div class="error-text">{{ $message }}</div>@enderror
        @error('max_price')<div class="error-text">{{ $message }}</div>@enderror
      </div>

      <div class="filter-group">
        <span class="label">Tipe kost</span>
        <div class="flex gap-1 wrap">
          @foreach(['' => 'Semua', 'putra' => 'Putra', 'putri' => 'Putri', 'campur' => 'Campur'] as $v => $l)
            <label class="pick"><input type="radio" name="type" value="{{ $v }}" @checked(($filters['type'] ?? '') === $v)><span style="padding:.4rem .85rem">{{ $l }}</span></label>
          @endforeach
        </div>
      </div>

      <div class="filter-group">
        <span class="label">Fasilitas</span>
        <div style="display:grid;gap:.45rem">
          @foreach($facilities as $f)
            <label class="check"><input type="checkbox" name="f[]" value="{{ $f->slug }}" @checked(in_array($f->slug, (array) ($filters['f'] ?? [])))> {{ $f->icon }} {{ $f->name }}</label>
          @endforeach
        </div>
      </div>

      <div class="filter-group" style="display:grid;gap:.45rem">
        <label class="check"><input type="checkbox" name="sharing" value="1" @checked(! empty($filters['sharing']))> Bisa berdua dalam satu kamar</label>
        <label class="check"><input type="checkbox" name="verified" value="1" @checked(! empty($filters['verified']))> Hanya yang terverifikasi</label>
      </div>

      <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'recommended' }}">
      <button class="btn btn-primary btn-block" type="submit"><x-icon name="search" :size="18"/> Terapkan filter</button>
      <a class="btn btn-ghost btn-block mt-1" href="{{ route('listings.index', ['campus_id' => '']) }}">Reset</a>
    </form>
  </aside>

  <div>
    <div class="toolbar">
      <div>
        <h1 style="font-size:1.6rem;margin:0">{{ $listings->total() }} kost ditemukan</h1>
        @if($campus)<span class="muted small">Jarak dihitung ke {{ $campus->name }}</span>@endif
      </div>
      <form method="GET" action="{{ route('listings.index') }}" class="flex items-center gap-1">
        @foreach(collect($filters)->except('sort') as $k => $v)
          @if(is_array($v))@foreach($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach
          @else<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
        @endforeach
        <label class="small muted" for="sort">Urutkan</label>
        <select class="select" id="sort" name="sort" style="width:auto" onchange="this.form.submit()">
          @foreach($sorts as $k => $l)<option value="{{ $k }}" @selected(($filters['sort'] ?? 'recommended') === $k)>{{ $l }}</option>@endforeach
        </select>
      </form>
    </div>

    <div class="type-tabs" role="tablist" aria-label="Filter jenis kost">
      @foreach(['' => 'Semua', 'putra' => '♂ Putra', 'putri' => '♀ Putri', 'campur' => '⚥ Campur'] as $val => $label)
        <a role="tab" class="type-tab type-{{ $val ?: 'all' }} {{ ($filters['type'] ?? '') === $val ? 'on' : '' }}" aria-selected="{{ ($filters['type'] ?? '') === $val ? 'true' : 'false' }}"
           href="{{ route('listings.index', array_filter(array_merge(collect($filters)->except('page')->all(), ['type' => $val]), fn ($v) => $v !== '' && $v !== null)) }}">{{ $label }}</a>
      @endforeach
    </div>

    @if(($filters['sort'] ?? '') === 'nearest' && ! $campus)
      <div class="alert-box alert-butter mb-2"><x-icon name="alert" :size="20"/> Pilih kampus tujuan di filter agar bisa diurutkan dari yang terdekat.</div>
    @endif

    @if($listings->count())
      <div class="list-grid" style="grid-template-columns:repeat(auto-fill,minmax(270px,1fr))">
        @foreach($listings as $listing)<x-listing-card :listing="$listing"/>@endforeach
      </div>
      {{ $listings->links() }}
    @else
      <div class="card empty">
        <div class="big">🔍</div>
        <h2>Belum ada kost yang cocok</h2>
        <p class="muted">Coba longgarkan filter harga, jarak, atau fasilitas.</p>
        <a class="btn btn-primary" href="{{ route('listings.index', ['campus_id' => '']) }}">Reset filter</a>
      </div>
    @endif
  </div>
</div>
@push('scripts')
<script>
  // Di layar lebar, panel filter selalu terbuka
  (function(){var p=document.getElementById('filters-panel');if(p&&window.matchMedia('(min-width:1021px)').matches)p.classList.remove('closed');})();
</script>
@endpush
@endsection
