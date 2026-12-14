@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<div class="auth">
  <div class="auth-art">
    <div class="center"><img src="{{ asset('images/hero.svg') }}" alt="" width="420" style="margin:0 auto 1rem"><h2>Selamat datang kembali 👋</h2><p class="muted">Lanjutkan pencarian kost impianmu.</p></div>
  </div>
  <div class="auth-form">
    <div class="auth-box">
      <h1 style="font-size:2rem">Masuk</h1>
      <p class="muted">Belum punya akun? <a href="{{ route('register') }}">Daftar gratis</a></p>
@if(filled(config('services.google.client_id')) && filled(config('services.google.client_secret')))
        <a class="btn btn-google btn-block btn-lg" href="{{ route('oauth.redirect') }}">
          <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.6 5.9c4.4-4.1 7-10.1 7-17.6z"/><path fill="#FBBC05" d="M10.5 28.7a14.5 14.5 0 0 1 0-9.4l-7.9-6.1a24 24 0 0 0 0 21.6l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.6-5.9c-2.1 1.4-4.9 2.3-8.3 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
           Masuk dengan Google
        </a>
        <div class="divider">atau pakai email</div>
        @endif
      <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="email" required autofocus placeholder="nama@email.com"/>
        <x-field name="password" label="Kata sandi" type="password" autocomplete="current-password" required/>
        <div class="flex between items-center mb-2">
          <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
          <a class="small" href="{{ route('password.request') }}">Lupa kata sandi?</a>
        </div>
        <button class="btn btn-primary btn-block btn-lg" type="submit">Masuk</button>
      </form>
    </div>
  </div>
</div>
@endsection
