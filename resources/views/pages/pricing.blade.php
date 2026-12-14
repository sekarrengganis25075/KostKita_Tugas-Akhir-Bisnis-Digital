@extends('layouts.app')
@section('title', 'Paket untuk Pemilik Kost')
@section('content')
<section class="section" style="padding-bottom:1rem">
  <div class="container center">
    <span class="eyebrow">Untuk pemilik kost</span>
    <h1>Isi kamar kosong, mulai dari gratis</h1>
    <p class="muted" style="max-width:56ch;margin-inline:auto">Mahasiswa mencari gratis. Kamu hanya membayar jika butuh jangkauan lebih luas. Komisi booking {{ config('kostkita.commission_percent') }}% hanya berlaku jika booking lewat platform berhasil.</p>
  </div>
</section>
<section class="section" style="padding-top:1rem">
  <div class="container grid grid-3">
    @foreach($plans as $key => $p)
      <div class="card plan {{ $key === 'premium' ? 'featured' : '' }}">
        @if($key === 'premium')<span class="chip chip-butter ribbon">Paling populer</span>@endif
        <h3>{{ $p['label'] }}</h3>
        <div class="p">{{ $p['price'] ? \App\Support\Format::rupiah($p['price']) : 'Rp0' }}<small class="muted" style="font-size:.9rem;font-family:var(--font)">{{ $p['price'] ? '/bulan' : '' }}</small></div>
        <ul>@foreach($p['features'] as $f)<li><x-icon name="check" :size="17"/> {{ $f }}</li>@endforeach</ul>
        @auth
          @if(auth()->user()->isOwner())
            <a class="btn {{ $key === 'premium' ? 'btn-primary' : 'btn-ghost' }} btn-block" href="{{ route('owner.plans') }}">{{ $key === 'free' ? 'Paket saya' : 'Pilih paket' }}</a>
          @else
            <a class="btn btn-ghost btn-block" href="{{ route('profile.edit') }}">Gunakan akun pemilik</a>
          @endif
        @else
          <a class="btn {{ $key === 'premium' ? 'btn-primary' : 'btn-ghost' }} btn-block" href="{{ route('register', ['role' => 'owner']) }}">Mulai sebagai pemilik</a>
        @endauth
      </div>
    @endforeach
  </div>
  <div class="container mt-4 faq" style="max-width:780px">
    <h2 class="center">Pertanyaan umum</h2>
    <details><summary>Apakah mahasiswa membayar untuk mencari kost?</summary><p class="muted mt-1 mb-0">Tidak. Pencarian, perbandingan, dan kontak WhatsApp gratis. Biaya hanya muncul jika kamu booking lewat platform: DP dan biaya layanan, tampil jelas sebelum bayar.</p></details>
    <details><summary>Bagaimana listing saya diverifikasi?</summary><p class="muted mt-1 mb-0">Admin memeriksa kelengkapan foto, harga, fasilitas, dan lokasi. Listing yang lolos tayang dengan lencana Terverifikasi, biasanya dalam 1×24 jam.</p></details>
    <details><summary>Kapan dana booking diterima?</summary><p class="muted mt-1 mb-0">Setelah kamu mengonfirmasi booking dan mahasiswa check-in. Jika tidak direspons {{ config('kostkita.owner_response_hours') }} jam, booking otomatis ditolak dan dana kembali 100% ke mahasiswa.</p></details>
    <details><summary>Bisakah ganti paket kapan saja?</summary><p class="muted mt-1 mb-0">Ya. Paket berlaku 30 hari. Memperpanjang paket yang sama menambah masa aktif dari tanggal berakhir.</p></details>
  </div>
</section>
@endsection
