@extends('layouts.app')
@section('title', 'Pesan')
@section('content')
<div class="container section" style="padding-top:2rem;max-width:760px">
  <div class="page-head"><div><span class="eyebrow">Tanya sebelum booking</span><h1>Pesan</h1></div></div>
  @forelse($threads as $t)
    <a class="card card-flat flex gap-2 items-center mb-1" href="{{ route('chat.show', [$t->listing, $t->student->id]) }}" style="text-decoration:none;color:inherit">
      <div style="flex:1;min-width:0"><b>{{ $t->listing->name }}</b>
        <div class="muted small">{{ auth()->user()->isOwner() ? $t->student->name : $t->listing->owner->name }}</div>
        <div class="small" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $t->last->body }}</div></div>
      <div class="small muted">{{ $t->last->created_at->diffForHumans() }}</div>
      @if($t->unread)<span class="count-pill">{{ $t->unread }}</span>@endif
    </a>
  @empty
    <div class="card empty"><div class="big">💬</div><h2>Belum ada percakapan</h2><p class="muted">Buka halaman kost lalu tekan “Tanya pemilik”.</p></div>
  @endforelse
</div>
@endsection
