@extends('layouts.dash')
@section('title', 'Kampus')
@section('dash')
<div class="page-head"><div><span class="eyebrow">Data master</span><h1>Kampus</h1></div></div>
<form method="POST" action="{{ route('admin.campuses.store') }}" class="card mb-3" novalidate>
  @csrf
  <h3>Tambah kampus</h3>
  <div class="row row-2"><x-field name="name" label="Nama kampus" required/><x-field name="short_name" label="Singkatan" required maxlength="20"/></div>
  <div class="row row-3"><x-field name="city" label="Kota" required/><x-field name="latitude" label="Latitude" required inputmode="decimal" placeholder="-7.1246"/><x-field name="longitude" label="Longitude" required inputmode="decimal" placeholder="112.7217"/></div>
  <button class="btn btn-primary" type="submit"><x-icon name="plus" :size="17"/> Tambah</button>
</form>

<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Kampus</th><th>Singkatan</th><th>Kota</th><th>Koordinat</th><th></th></tr></thead>
  <tbody>
  @foreach($campuses as $c)
    <tr>
      <td colspan="5" style="padding:0">
        <form method="POST" action="{{ route('admin.campuses.update', $c) }}" class="flex gap-1 items-center wrap" style="padding:.7rem .9rem">
          @csrf @method('PUT')
          <input class="input" name="name" value="{{ $c->name }}" aria-label="Nama" style="flex:2;min-width:180px">
          <input class="input" name="short_name" value="{{ $c->short_name }}" aria-label="Singkatan" style="flex:.6;min-width:80px">
          <input class="input" name="city" value="{{ $c->city }}" aria-label="Kota" style="flex:1;min-width:100px">
          <input class="input" name="latitude" value="{{ $c->latitude }}" aria-label="Latitude" style="flex:1;min-width:100px">
          <input class="input" name="longitude" value="{{ $c->longitude }}" aria-label="Longitude" style="flex:1;min-width:100px">
          <button class="btn btn-sm" type="submit">Simpan</button>
        </form>
        <form method="POST" action="{{ route('admin.campuses.destroy', $c) }}" data-confirm="Hapus {{ $c->short_name }}?" style="padding:0 .9rem .6rem;margin-top:-.3rem">@csrf @method('DELETE')<button class="link-btn small" type="submit" style="color:var(--rose-t)">Hapus</button></form>
      </td>
    </tr>
  @endforeach
  </tbody></table></div></div>
@endsection
