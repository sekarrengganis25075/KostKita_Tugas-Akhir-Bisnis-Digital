@extends('layouts.app')
@section('title', 'Lupa kata sandi')
@section('content')
<div class="auth" style="grid-template-columns:1fr">
  <div class="auth-form">
    <div class="auth-box card">
      <h1 style="font-size:1.8rem">Lupa kata sandi?</h1>
      <p class="muted">Masukkan email akunmu, kami kirim tautan untuk mengatur ulang kata sandi.</p>
      <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus/>
        <button class="btn btn-primary btn-block" type="submit">Kirim tautan</button>
      </form>
      <p class="center small mt-2"><a href="{{ route('login') }}">← Kembali masuk</a></p>
    </div>
  </div>
</div>
@endsection
