@extends('layouts.app')
@section('title', 'Favorit')
@section('content')
<div class="container section" style="padding-top:2rem">
  <div class="page-head"><div><span class="eyebrow">Tersimpan</span><h1>Kost favoritku</h1></div></div>
  @if($listings->count())
    <p class="muted">Kamu akan mendapat notifikasi jika kost yang sedang penuh punya kamar kosong lagi. 🔔</p>
    <div class="list-grid">@foreach($listings as $l)<x-listing-card :listing="$l" :show-distance="false"/>@endforeach</div>
  @else
    <div class="card empty"><div class="big">💜</div><h2>Belum ada favorit</h2><p class="muted">Tekan ikon hati pada kost yang kamu suka.</p><a class="btn btn-primary" href="{{ route('listings.index') }}">Cari kost</a></div>
  @endif
</div>
@endsection
