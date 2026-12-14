@extends('layouts.app')
@section('title', 'Atur ulang kata sandi')
@section('content')
<div class="auth" style="grid-template-columns:1fr">
  <div class="auth-form">
    <div class="auth-box card">
      <h1 style="font-size:1.8rem">Kata sandi baru</h1>
      <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email" type="email" :value="$email" required/>
        <x-field name="password" label="Kata sandi baru" type="password" required hint="Min. 8 karakter, ada huruf & angka."/>
        <x-field name="password_confirmation" label="Ulangi kata sandi" type="password" required/>
        <button class="btn btn-primary btn-block" type="submit">Simpan kata sandi</button>
      </form>
    </div>
  </div>
</div>
@endsection
