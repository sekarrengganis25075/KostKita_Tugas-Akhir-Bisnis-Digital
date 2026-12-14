@extends('layouts.app')
@section('title', 'Daftar')
@section('content')
<div class="auth">
  <div class="auth-art">
    <div class="center"><img src="{{ asset('images/hero.svg') }}" alt="" width="420" style="margin:0 auto 1rem"><h2>Mulai dalam 1 menit ✨</h2><p class="muted">Gratis untuk mahasiswa. Pemilik bisa pasang listing tanpa biaya.</p></div>
  </div>
  <div class="auth-form">
    <div class="auth-box">
      <h1 style="font-size:2rem">Buat akun</h1>
      <p class="muted">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
      @php($selected = old('role', $role))
      @if(filled(config('services.google.client_id')) && filled(config('services.google.client_secret')))
        <a class="btn btn-google btn-block btn-lg" href="{{ route('oauth.redirect', ['role' => $selected]) }}" id="google-register" data-base="{{ route('oauth.redirect') }}">
          <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.6 5.9c4.4-4.1 7-10.1 7-17.6z"/><path fill="#FBBC05" d="M10.5 28.7a14.5 14.5 0 0 1 0-9.4l-7.9-6.1a24 24 0 0 0 0 21.6l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.6-5.9c-2.1 1.4-4.9 2.3-8.3 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
          Daftar dengan Google
        </a>
        <div class="divider">atau pakai email</div>
        @endif
      @if(filled(config('services.google.client_id')) && filled(config('services.google.client_secret')))<p class="hint center" style="margin-top:-.3rem">Dengan Google, kamu menyetujui <a href="{{ route('privacy') }}" target="_blank">Kebijakan Privasi</a> KostKita.</p>@endif
      <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf
        <div class="field">
          <span class="label">Saya adalah</span>
          <div class="role-switch pick-pay">
            <label class="pick"><input type="radio" name="role" value="student" @checked($selected === 'student')><span>🎓 Mahasiswa<small>Cari & booking kost</small></span></label>
            <label class="pick"><input type="radio" name="role" value="owner" @checked($selected === 'owner')><span>🏠 Pemilik kost<small>Pasang & kelola listing</small></span></label>
          </div>
          @error('role')<div class="error-text">{{ $message }}</div>@enderror
        </div>
        <x-field name="name" label="Nama lengkap" autocomplete="name" required/>
        <x-field name="email" label="Email" type="email" autocomplete="email" required/>
        <x-field name="phone" label="Nomor WhatsApp" type="tel" placeholder="081234567890" autocomplete="tel" hint="Wajib untuk pemilik kost, opsional untuk mahasiswa."/>
        <div class="field">
          <label for="campus_id">Kampus (opsional, untuk mahasiswa)</label>
          <select class="select" id="campus_id" name="campus_id">
            <option value="">— Pilih kampus —</option>
            @foreach($campuses as $c)<option value="{{ $c->id }}" @selected(old('campus_id') == $c->id)>{{ $c->name }}</option>@endforeach
          </select>
          @error('campus_id')<div class="error-text">{{ $message }}</div>@enderror
        </div>
        <div class="row row-2">
          <x-field name="password" label="Kata sandi" type="password" autocomplete="new-password" required hint="Min. 8 karakter, ada huruf & angka."/>
          <x-field name="password_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" required/>
        </div>
        <div class="field">
          <label class="check"><input type="checkbox" name="privacy" value="1" @checked(old('privacy'))>
            <span>Saya telah membaca dan menyetujui <a href="{{ route('privacy') }}" target="_blank">Kebijakan Privasi</a> serta pemrosesan data pribadi saya sesuai UU PDP.</span></label>
          @error('privacy')<div class="error-text">{{ $message }}</div>@enderror
        </div>
        <button class="btn btn-primary btn-block btn-lg" type="submit">Daftar</button>
      </form>
    </div>
  </div>
</div>
@push('scripts')
<script>
  (function () {
    var g = document.getElementById('google-register'); if (!g) return;
    document.querySelectorAll('input[name=role]').forEach(function (r) {
      r.addEventListener('change', function () { g.href = g.dataset.base + '?role=' + r.value; });
    });
  })();
</script>
@endpush
@endsection
