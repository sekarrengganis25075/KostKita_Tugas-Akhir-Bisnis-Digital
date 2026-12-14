@extends('layouts.app')
@section('title', 'Kebijakan Privasi')
@section('content')
<div class="container section prose" style="max-width:780px;padding-top:2rem">
  <span class="eyebrow">UU No. 27 Tahun 2022</span>
  <h1>Kebijakan Privasi</h1>
  <p class="muted">Terakhir diperbarui {{ now()->translatedFormat('d F Y') }}. Dokumen ini adalah ringkasan untuk prototipe KostKita dan perlu ditinjau ahli hukum sebelum produksi.</p>

  <h2>Data yang kami kumpulkan</h2>
  <ul>
    <li><b>Akun:</b> nama, email, kata sandi (disimpan dalam bentuk acak yang tidak bisa dibaca siapa pun, termasuk tim KostKita), nomor WhatsApp, kampus, dan budget (opsional).</li>
    <li><b>Aktivitas:</b> favorit, daftar perbandingan, booking, ulasan, dan laporan.</li>
    <li><b>Pemilik kost:</b> data listing, foto properti, dan riwayat langganan.</li>
  </ul>

  <h2>Tujuan penggunaan</h2>
  <p>Data dipakai untuk menjalankan layanan pencarian, booking, verifikasi listing, pencegahan penipuan, dan notifikasi. Kami tidak menjual data pribadi dan tidak memakai pola gelap (dark pattern): semua biaya tampil sebelum pembayaran dan persetujuan tidak dicentang otomatis.</p>

  <h2>Dasar persetujuan</h2>
  <p>Kami memproses data setelah kamu memberi persetujuan eksplisit saat mendaftar. Waktu persetujuan dicatat pada akunmu.</p>

  <h2>Hak kamu</h2>
  <ul>
    <li>Mengakses dan memperbarui data di halaman <a href="{{ auth()->check() ? route('profile.edit') : route('login') }}">Profil</a>.</li>
    <li>Menghapus akun dan seluruh data terkait kapan saja dari halaman Profil.</li>
    <li>Menarik persetujuan dengan menghapus akun atau menghubungi admin.</li>
  </ul>

  <h2>Keamanan</h2>
  <p>Kata sandi diacak secara satu arah sehingga tidak bisa dibaca balik, akses dibatasi per peran (mahasiswa, pemilik, admin), percobaan login dibatasi, dan data kartu tidak disimpan karena pembayaran memakai payment gateway berlisensi.</p>

  <h2>Kontak</h2>
  <p>Pertanyaan terkait privasi dapat dikirim ke admin KostKita melalui menu laporan atau email resmi yang tercantum pada produksi.</p>
</div>
@endsection
