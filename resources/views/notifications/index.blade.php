@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
<div class="container section" style="padding-top:2rem;max-width:760px">
  <div class="page-head"><div><span class="eyebrow">Kotak masuk</span><h1>Notifikasi</h1></div>
    @if(auth()->user()->unreadNotifications()->count())<form method="POST" action="{{ route('notifications.readAll') }}">@csrf<button class="btn btn-ghost btn-sm" type="submit"><x-icon name="check" :size="16"/> Tandai semua dibaca</button></form>@endif
  </div>
  @forelse($notifications as $n)
    <a class="notif {{ $n->read_at ? '' : 'unread' }}" href="{{ route('notifications.read', $n->id) }}">
      <div class="ic s-{{ in_array($n->data['tone'] ?? 'lav', ['lav','mint','peach','sky','butter','rose']) ? ($n->data['tone'] ?? 'lav') : 'lav' }}"><x-icon name="bell" :size="19"/></div>
      <div style="flex:1"><b>{{ $n->data['title'] ?? 'Notifikasi' }}</b><div class="muted">{{ $n->data['body'] ?? '' }}</div><div class="small muted mt-1">{{ $n->created_at->diffForHumans() }}</div></div>
      @unless($n->read_at)<span class="chip chip-lav">Baru</span>@endunless
    </a>
  @empty
    <div class="card empty"><div class="big">🔔</div><h2>Belum ada notifikasi</h2><p class="muted">Kabar booking, verifikasi, dan kamar kosong akan muncul di sini.</p></div>
  @endforelse
  {{ $notifications->links() }}
</div>
@endsection
