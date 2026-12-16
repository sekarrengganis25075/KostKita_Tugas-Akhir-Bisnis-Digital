@extends('layouts.app')
@section('title', 'Profil & Keamanan')
@section('content')
<div class="container section" style="padding-top:2rem;max-width:820px">
  <div class="page-head"><div><span class="eyebrow">Akun</span><h1>Profil & keamanan</h1></div><span class="chip chip-lav chip-lg">{{ $user->role_label }}</span></div>

  <form method="POST" action="{{ route('profile.update') }}" class="card mb-3" novalidate>
    @csrf @method('PUT')
    <h3>Data diri</h3>
    <div class="row row-2">
      <x-field name="name" label="Nama lengkap" :value="$user->name" required/>
      <div class="field"><label>Email</label><input class="input" value="{{ $user->email }}" disabled><div class="hint">Email tidak dapat diubah.</div></div>
    </div>
    <x-field name="phone" label="Nomor WhatsApp" type="tel" :value="$user->phone" placeholder="081234567890" :hint="$user->isOwner() ? 'Dipakai mahasiswa untuk menghubungimu.' : null"/>
    @if($user->isStudent())
      <div class="row row-2">
        <div class="field"><label for="campus_id">Kampus</label>
          <select class="select" id="campus_id" name="campus_id"><option value="">— Belum dipilih —</option>
            @foreach($campuses as $c)<option value="{{ $c->id }}" @selected(old('campus_id', $user->campus_id) == $c->id)>{{ $c->name }}</option>@endforeach</select>
          @error('campus_id')<div class="error-text">{{ $message }}</div>@enderror
          <div class="hint">Dipakai untuk menghitung jarak otomatis.</div></div>
        <x-field name="budget_max" label="Budget maksimal / bulan" type="number" prefix="Rp" :value="$user->budget_max" step="50000" min="100000"/>
      </div>
    @endif
    @if($user->isOwner())
      <h3 class="mt-2">Rekening pencairan</h3>
      <p class="muted small">Dana DP dicairkan admin ke rekening ini (H+1 setelah check-in).</p>
      <div class="row row-2">
        <x-field name="bank_name" label="Bank / e-wallet" :value="$user->bank_name" placeholder="BCA, BRI, Dana..."/>
        <x-field name="bank_account_number" label="Nomor rekening" :value="$user->bank_account_number" inputmode="numeric" placeholder="1234567890"/>
      </div>
      <x-field name="bank_account_name" label="Nama pemilik rekening" :value="$user->bank_account_name" placeholder="Sesuai buku tabungan"/>
    @endif
    <button class="btn btn-primary" type="submit">Simpan perubahan</button>
  </form>

  <form method="POST" action="{{ route('profile.password') }}" class="card mb-3" novalidate>
    @csrf @method('PUT')
    <h3>{{ $user->password_set ? 'Ganti kata sandi' : 'Buat kata sandi' }}</h3>
    @if($user->password_set)
      <x-field name="current_password" label="Kata sandi saat ini" type="password" autocomplete="current-password" required/>
    @else
      <p class="muted">Akunmu dibuat lewat Google. Buat kata sandi kalau kamu juga ingin masuk memakai email.</p>
    @endif
    <div class="row row-2">
      <x-field name="password" label="Kata sandi baru" type="password" autocomplete="new-password" required hint="Min. 8 karakter, ada huruf & angka."/>
      <x-field name="password_confirmation" label="Ulangi kata sandi baru" type="password" autocomplete="new-password" required/>
    </div>
    <button class="btn btn-primary" type="submit">Ubah kata sandi</button>
  </form>

  @unless($user->isAdmin())
  <form method="POST" action="{{ route('profile.destroy') }}" class="card danger-zone" data-confirm="Hapus akun dan semua datamu secara permanen?" novalidate>
    @csrf @method('DELETE')
    <h3>Hapus akun & data</h3>
    <p class="muted">Sesuai hak penghapusan data pada UU PDP, kamu dapat menghapus akun beserta data booking, favorit, dan listing{{ $user->isOwner() ? ' (termasuk semua foto)' : '' }}. Tindakan ini tidak bisa dibatalkan.</p>
    @if($user->password_set)<x-field name="current_password" label="Konfirmasi dengan kata sandi" type="password" autocomplete="current-password"/>@endif
    <button class="btn btn-rose" type="submit"><x-icon name="trash" :size="17"/> Hapus akun saya</button>
  </form>
  @endunless
</div>
@endsection
