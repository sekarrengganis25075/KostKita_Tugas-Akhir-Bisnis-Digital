@extends('layouts.app')

@section('content')
<div class="container dash">
  <aside class="side" aria-label="Menu dashboard">
    @auth
      @if(auth()->user()->isOwner())
        <div class="side-title">Pemilik kost</div>
        <a href="{{ route('owner.dashboard') }}" class="{{ request()->routeIs('owner.dashboard') ? 'active' : '' }}"><x-icon name="grid" :size="18"/> Ringkasan</a>
        <a href="{{ route('owner.listings.index') }}" class="{{ request()->routeIs('owner.listings.*') ? 'active' : '' }}"><x-icon name="building" :size="18"/> Listing saya</a>
        <a href="{{ route('owner.bookings.index') }}" class="{{ request()->routeIs('owner.bookings.*') ? 'active' : '' }}"><x-icon name="calendar" :size="18"/> Booking masuk</a>
        <a href="{{ route('owner.payouts.index') }}" class="{{ request()->routeIs('owner.payouts.*') ? 'active' : '' }}"><x-icon name="wallet" :size="18"/> Pencairan dana</a>
        <a href="{{ route('owner.plans') }}" class="{{ request()->routeIs('owner.plans*') ? 'active' : '' }}"><x-icon name="crown" :size="18"/> Paket langganan</a>
      @else
        <div class="side-title">Admin</div>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><x-icon name="grid" :size="18"/> Ringkasan</a>
        <a href="{{ route('admin.listings.index') }}" class="{{ request()->routeIs('admin.listings.*') ? 'active' : '' }}"><x-icon name="shield" :size="18"/> Verifikasi listing</a>
        <a href="{{ route('admin.payouts.index') }}" class="{{ request()->routeIs('admin.payouts.*') ? 'active' : '' }}"><x-icon name="wallet" :size="18"/> Pencairan dana</a>
        <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}"><x-icon name="flag" :size="18"/> Laporan</a>
        <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}"><x-icon name="users" :size="18"/> Pengguna</a>
        <a href="{{ route('admin.campuses.index') }}" class="{{ request()->routeIs('admin.campuses.*') ? 'active' : '' }}"><x-icon name="pin" :size="18"/> Kampus</a>
      @endif
    @endauth
  </aside>
  <section>@yield('dash')</section>
</div>
@endsection
