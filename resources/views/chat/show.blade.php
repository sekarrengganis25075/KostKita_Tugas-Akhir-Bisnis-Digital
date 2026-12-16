@extends('layouts.app')
@section('title', 'Chat '.$listing->name)
@section('content')
<div class="container section" style="padding-top:2rem;max-width:760px">
  <a href="{{ route('chat.index') }}" class="small muted">← Semua pesan</a>
  <div class="page-head mt-1"><div><span class="eyebrow">Chat dengan {{ $other->name }}</span><h1 style="font-size:1.6rem">{{ $listing->name }}</h1></div>
    <a class="btn btn-ghost btn-sm" href="{{ route('listings.show', $listing) }}">Lihat kost</a></div>

  @unless($unlocked)
    <div class="alert-box alert-butter mb-2 small" role="note"><x-icon name="shield" :size="18"/><div>Nomor telepon otomatis disamarkan sebelum booking dikonfirmasi. Transaksi dan pembayaran hanya lewat KostKita supaya dana kamu aman.</div></div>
  @endunless

  <div class="card chat-box" id="chat-box" data-poll="{{ route('chat.poll', [$listing, $student->id]) }}" data-count="{{ $messages->count() }}">
    @include('chat._messages', ['messages' => $messages, 'me' => auth()->id()])
  </div>

  <form method="POST" action="{{ route('chat.store', [$listing, $student->id]) }}" class="card mt-2" novalidate>@csrf
    <div class="field" style="margin:0"><label for="body">Pesan</label>
      <textarea class="textarea @error('body') is-invalid @enderror" id="body" name="body" rows="2" maxlength="1000" placeholder="Tulis pesan…" required>{{ old('body') }}</textarea>
      @error('body')<div class="error-text">{{ $message }}</div>@enderror</div>
    <button class="btn btn-primary mt-1" type="submit">Kirim</button>
    @if(auth()->user()->isStudent())<a class="btn btn-mint mt-1" href="{{ route('bookings.create', $listing) }}">Langsung booking</a>@endif
  </form>
</div>
@endsection
