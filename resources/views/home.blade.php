@extends('layouts.app')

@section('body_class', 'home')
@section('content')
<section class="hero">
  <span class="blob blob-a" aria-hidden="true"></span><span class="blob blob-b" aria-hidden="true"></span>
  <div class="container hero-grid">
    <div>
      <span class="chip chip-peach chip-lg rise" style="--d:.05s">🎓 Mahasiswa UTM & sekitar Bangkalan</span>
      <h1 class="mt-2 rise" style="--d:.15s">Cari kost <em>tanpa ribet</em>, dekat UTM.</h1>
      <p class="muted rise" style="font-size:1.1rem;max-width:52ch;--d:.28s">Bandingkan harga, fasilitas, jarak, dan ketersediaan kamar dalam satu platform. Format informasi seragam, listing terverifikasi, tanpa biaya tak terduga.</p>

      <form class="search-card rise" style="--d:.4s" action="{{ route('listings.index') }}" method="GET" role="search">
        <div><label class="label" for="hq">Cari</label><input class="input" id="hq" name="q" placeholder="Nama kost atau daerah…"></div>
        <div><label class="label" for="hc">Kampus</label>
          <select class="select" id="hc" name="campus_id">
            <option value="">Semua kampus</option>
            @foreach($campuses as $c)<option value="{{ $c->id }}" @selected(auth()->user()?->campus_id == $c->id)>{{ $c->short_name }} — {{ $c->city }}</option>@endforeach
          </select></div>
        <div><label class="label" for="hb">Budget maks.</label>
          <select class="select" id="hb" name="max_price">
            <option value="">Berapa saja</option>
            @foreach([500000, 750000, 1000000, 1250000, 1500000, 2000000] as $b)<option value="{{ $b }}" @selected(auth()->user()?->budget_max == $b)>≤ @rupiah($b)</option>@endforeach
          </select></div>
        <button class="btn btn-primary btn-lg" style="align-self:end" type="submit"><x-icon name="search" :size="20"/> Cari</button>
      </form>

      <div class="quick rise" style="--d:.52s" aria-label="Pencarian cepat">
        <a class="chip chip-mint chip-lg" href="{{ route('listings.index', ['sort' => 'nearest', 'campus_id' => auth()->user()?->campus_id ?? $campuses->first()?->id]) }}">📍 Dekat kampus</a>
        <a class="chip chip-butter chip-lg" href="{{ route('listings.index', ['sort' => 'cheapest']) }}">💸 Termurah</a>
        <a class="chip chip-sky chip-lg" href="{{ route('listings.index', ['f' => ['wifi']]) }}">📶 Ber-Wi-Fi</a>
        <a class="chip chip-rose chip-lg" href="{{ route('listings.index', ['type' => 'putri']) }}">🌸 Kost putri</a>
        <a class="chip chip-lav chip-lg" href="{{ route('listings.index', ['verified' => 1, 'available' => 1]) }}">✅ Terverifikasi & tersedia</a>
      </div>

      <div class="stats-row rise" style="--d:.64s">
        <div><b><span data-count="{{ $stats['listings'] }}">{{ $stats['listings'] }}</span>+</b><span class="muted small">kost aktif</span></div>
        <div><b><span data-count="{{ $stats['verified'] }}">{{ $stats['verified'] }}</span></b><span class="muted small">terverifikasi admin</span></div>
        <div><b><span data-count="{{ $stats['areas'] }}">{{ $stats['areas'] }}</span></b><span class="muted small">area sekitar UTM</span></div>
      </div>
    </div>
    @php($heroPhoto = collect(['jpg', 'jpeg', 'webp', 'png'])->first(fn ($e) => file_exists(public_path("images/hero.$e"))))
    <div class="hero-art rise" style="--d:.3s">
      @if($heroPhoto)
        <img class="hero-photo" src="{{ asset("images/hero.$heroPhoto") }}" alt="Suasana kost dan lingkungan sekitar UTM" width="900" height="720">
      @else
        <img class="float-y" src="{{ asset('images/hero.svg') }}" alt="Ilustrasi gedung kampus dan rumah kost dengan penanda lokasi" width="900" height="720">
      @endif
      <div class="float-card fc-a"><span>⭐</span><div><b>4,8</b><small>rating penghuni</small></div></div>
      <div class="float-card fc-b"><span>📍</span><div><b>5 menit</b><small>ke gerbang UTM</small></div></div>
    </div>
  </div>
</section>

<section class="section reveal" style="padding-top:1rem">
  <div class="container">
    <div class="section-head">
      <div><span class="eyebrow">Pilihan untukmu</span><h2 style="margin:0">Kost rekomendasi minggu ini</h2></div>
      <a class="btn btn-ghost" href="{{ route('listings.index') }}">Lihat semua <x-icon name="arrow" :size="16"/></a>
    </div>
    <div class="list-grid">
      @foreach($featured as $listing)<x-listing-card :listing="$listing" :show-distance="false"/>@endforeach
    </div>
  </div>
</section>

<section class="section reveal">
  <div class="container">
    <div class="center mb-3"><span class="eyebrow">Kenapa KostKita</span><h2>Enam masalah pencari kost, satu solusi</h2></div>
    <div class="grid grid-3">
      @foreach([
        ['🗂️','lav','Satu platform','Tidak perlu lagi membuka Instagram, grup WhatsApp, dan marketplace satu per satu.'],
        ['📋','mint','Informasi seragam','Harga, fasilitas, aturan, dan biaya tambahan tampil dengan format yang sama.'],
        ['🟢','butter','Status kamar jelas','Lihat langsung sisa kamar tanpa harus chat pemilik satu per satu.'],
        ['⚖️','sky','Bandingkan 3 kost','Tabel sejajar harga, jarak, fasilitas, dan aturan dengan penanda yang terbaik.'],
        ['📍','peach','Jarak ke kampus','Pilih kampusmu, urutkan dari yang terdekat, dan filter radius.'],
        ['🛡️','rose','Terverifikasi & ulasan','Admin memeriksa listing, penghuni memberi ulasan, dan ada tombol laporkan.'],
      ] as [$e,$t,$h,$d])
        <div class="card s-{{ $t }}" style="color:var(--ink)">
          <div style="font-size:2rem">{{ $e }}</div><h3>{{ $h }}</h3><p class="muted" style="margin:0">{{ $d }}</p>
        </div>
      @endforeach
    </div>
  </div>
</section>

<section class="section reveal" style="padding-top:0">
  <div class="container">
    <div class="center mb-3"><span class="eyebrow">Cara kerja</span><h2>Dari cari sampai pegang kunci</h2></div>
    <div class="grid grid-4">
      @foreach([['Cari & filter','lav','Pilih kampus dan budget, saring dengan fasilitas dan tipe.'],['Bandingkan','mint','Tambahkan hingga 3 kost lalu lihat tabel perbandingannya.'],['Hubungi / booking','peach','Chat pemilik via WhatsApp atau bayar DP lewat QRIS/VA/e-wallet.'],['Check-in','sky','Tunjukkan e-voucher saat tiba. Beri ulasan setelah menghuni.']] as $i => [$h,$t,$d])
        <div class="card step"><div class="num s-{{ $t }}">{{ $i + 1 }}</div><h3>{{ $h }}</h3><p class="muted" style="margin:0">{{ $d }}</p></div>
      @endforeach
    </div>
  </div>
</section>

@guest
<section class="section reveal" style="padding-top:0">
  <div class="container">
    <div class="cta-band">
      <div><h2 style="margin-bottom:.3rem">Punya kost? Isi kamar kosongmu lebih cepat.</h2><p class="muted" style="margin:0">Pasang listing gratis di depan ribuan mahasiswa. Upgrade untuk statistik & posisi unggulan.</p></div>
      <div class="flex gap-1 wrap"><a class="btn btn-primary btn-lg" href="{{ route('register', ['role' => 'owner']) }}">Daftarkan kost</a><a class="btn btn-ghost btn-lg" href="{{ route('pricing') }}">Lihat paket</a></div>
    </div>
  </div>
</section>
@endguest
@endsection
