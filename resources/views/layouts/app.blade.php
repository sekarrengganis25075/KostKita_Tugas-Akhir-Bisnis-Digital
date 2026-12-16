<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@hasSection('title')@yield('title') · KostKita @else KostKita — Cari kost tanpa ribet @endif</title>
  <meta name="description" content="@yield('description', 'Cari, bandingkan, dan booking kost dekat kampus. Informasi lengkap, seragam, dan terverifikasi.')">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='28' fill='%236A58E0'/%3E%3Cpath d='M50 20 22 44v34h20V56h16v22h20V44z' fill='%23fff'/%3E%3C/svg%3E">
  <script>document.documentElement.classList.add('js');setTimeout(function(){document.documentElement.classList.add('failsafe')},4500);</script>
  @stack('head')
</head>
<body class="@yield('body_class')" @auth data-live="{{ route('live.poll') }}" data-unread="{{ $unreadCount ?? 0 }}" @endauth>
<a class="skip" href="#main">Lewati ke konten</a>
@php($u = auth()->user())
<header class="nav" id="site-nav">
  <div class="container nav-in">
    <a href="{{ route('home') }}" class="logo"><span class="logo-mark"><x-icon name="home-pin" :size="20"/></span>KostKita</a>
    <nav class="nav-links" id="nav-links" aria-label="Menu utama">
      <a href="{{ route('listings.index') }}" class="{{ request()->routeIs('listings.*') ? 'active' : '' }}">Cari Kost</a>
      <a href="{{ route('compare.index') }}" class="{{ request()->routeIs('compare.*') ? 'active' : '' }}">Bandingkan @if(count($compareIds))<span class="count-pill">{{ count($compareIds) }}</span>@endif</a>
      @if($u && $u->isStudent())
        <a href="{{ route('favorites.index') }}" class="{{ request()->routeIs('favorites.*') ? 'active' : '' }}">Favorit</a>
        <a href="{{ route('bookings.index') }}" class="{{ request()->routeIs('bookings.*') ? 'active' : '' }}">Booking Saya</a>
      @endif
      @if($u && ($u->isStudent() || $u->isOwner()))<a href="{{ route('chat.index') }}" class="{{ request()->routeIs('chat.*') ? 'active' : '' }}">Pesan</a>@endif
      @if($u && $u->isOwner())<a href="{{ route('owner.dashboard') }}" class="{{ request()->routeIs('owner.*') ? 'active' : '' }}">Dashboard Pemilik</a>@endif
      @if($u && $u->isAdmin())<a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.*') ? 'active' : '' }}">Panel Admin</a>@endif
      @if(! $u || $u->isOwner())<a href="{{ route('pricing') }}" class="{{ request()->routeIs('pricing') ? 'active' : '' }}">Untuk Pemilik Kost</a>@endif
    </nav>
    <div class="nav-right">
      @auth
        <a href="{{ route('notifications.index') }}" class="icon-btn" id="bell" title="Notifikasi" aria-label="Notifikasi">
          <x-icon name="bell" :size="19"/><span class="dot" id="bell-dot" @if(! $unreadCount) hidden @endif>{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
        </a>
        <details class="menu">
          <summary class="avatar" aria-label="Menu akun">@if($u->avatar)<img src="{{ $u->avatar }}" alt="" referrerpolicy="no-referrer">@else{{ $u->initials }}@endif</summary>
          <div class="menu-panel">
            <div class="menu-head"><b>{{ $u->name }}</b><span class="muted small">{{ $u->role_label }} · {{ $u->email }}</span></div>
            @if($u->isStudent())
              <a href="{{ route('bookings.index') }}"><x-icon name="calendar" :size="18"/> Booking saya</a>
              <a href="{{ route('favorites.index') }}"><x-icon name="heart" :size="18"/> Favorit</a>
            @elseif($u->isOwner())
              <a href="{{ route('owner.dashboard') }}"><x-icon name="grid" :size="18"/> Dashboard</a>
              <a href="{{ route('owner.plans') }}"><x-icon name="crown" :size="18"/> Paket langganan</a>
            @else
              <a href="{{ route('admin.dashboard') }}"><x-icon name="grid" :size="18"/> Panel admin</a>
            @endif
            <a href="{{ route('profile.edit') }}"><x-icon name="user" :size="18"/> Profil & keamanan</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit"><x-icon name="logout" :size="18"/> Keluar</button></form>
          </div>
        </details>
      @else
        <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Masuk</a>
        <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar</a>
      @endauth
    </div>
    <button class="icon-btn nav-toggle" id="nav-toggle" aria-label="Buka menu" aria-expanded="false" aria-controls="nav-links"><x-icon name="menu" :size="20"/></button>
  </div>
</header>

<main id="main">
  @include('partials.flash')
  @yield('content')
</main>

@if(count($compareIds) && ! request()->routeIs('compare.*'))
  <div class="cmp-bar">
    <span><x-icon name="columns" :size="18"/> {{ count($compareIds) }}/{{ config('kostkita.max_compare') }} kost dipilih</span>
    <a class="btn btn-sm" href="{{ route('compare.index') }}">Bandingkan <x-icon name="arrow" :size="16"/></a>
  </div>
@endif

@unless(request()->routeIs('login', 'register', 'password.*'))
<footer class="footer">
  <div class="container footer-grid">
    <div>
      <a href="{{ route('home') }}" class="logo mb-1"><span class="logo-mark"><x-icon name="home-pin" :size="20"/></span>KostKita</a>
      <p class="muted">Cari kost tanpa ribet. Bandingkan harga, fasilitas, lokasi, dan ketersediaan dalam satu platform untuk mahasiswa.</p>
    </div>
    <div>
      <b>Jelajahi</b>
      <a href="{{ route('listings.index') }}">Cari kost</a>
      <a href="{{ route('compare.index') }}">Bandingkan kost</a>
      @if(! $u || $u->isOwner())<a href="{{ route('pricing') }}">Paket untuk pemilik</a>@endif
    </div>
    <div>
      <b>Informasi</b>
      <a href="{{ route('privacy') }}">Kebijakan privasi (UU PDP)</a>
      <a href="{{ route('register', ['role' => 'owner']) }}">Daftarkan kostmu</a>
      <span class="muted small">© {{ date('Y') }} KostKita · Proyek Bisnis Digital</span>
    </div>
  </div>
</footer>
@endunless

<script src="{{ asset('js/app.js') }}" defer></script>
@stack('scripts')
</body>
</html>
