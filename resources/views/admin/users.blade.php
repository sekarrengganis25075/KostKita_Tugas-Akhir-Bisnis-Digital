@extends('layouts.dash')
@section('title', 'Pengguna')
@section('dash')
<div class="page-head"><div><span class="eyebrow">Manajemen akun</span><h1>Pengguna</h1></div></div>
<form method="GET" class="flex gap-1 mb-2 wrap">
  <input class="input" name="q" value="{{ $q }}" placeholder="Cari nama atau email…" aria-label="Cari pengguna" style="max-width:300px">
  <select class="select" name="role" style="width:auto" aria-label="Peran">
    <option value="">Semua peran</option>@foreach(['student' => 'Mahasiswa', 'owner' => 'Pemilik', 'admin' => 'Admin'] as $k => $l)<option value="{{ $k }}" @selected($role === $k)>{{ $l }}</option>@endforeach
  </select>
  <button class="btn" type="submit"><x-icon name="search" :size="17"/> Cari</button>
</form>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Pengguna</th><th>Peran</th><th>Paket</th><th>Bergabung</th><th>Status</th><th></th></tr></thead>
  <tbody>
  @foreach($users as $u)
    <tr>
      <td><b>{{ $u->name }}</b><div class="muted small">{{ $u->email }}</div></td>
      <td><span class="chip chip-{{ ['student' => 'sky', 'owner' => 'peach', 'admin' => 'lav'][$u->role] }}">{{ $u->role_label }}</span></td>
      <td>{{ $u->isOwner() ? config('kostkita.plans.' . $u->active_plan . '.label') : '—' }}</td>
      <td class="muted small nowrap">{{ $u->created_at->translatedFormat('d M Y') }}</td>
      <td>@if($u->is_suspended)<span class="chip chip-rose">Ditangguhkan</span>@else<span class="chip chip-mint">Aktif</span>@endif</td>
      <td>@unless($u->isAdmin())
        <form method="POST" action="{{ route('admin.users.suspend', $u) }}" data-confirm="{{ $u->is_suspended ? 'Aktifkan kembali akun ini?' : 'Tangguhkan akun ini?' }}">@csrf
          <button class="btn btn-sm {{ $u->is_suspended ? 'btn-mint' : 'btn-rose' }}" type="submit">{{ $u->is_suspended ? 'Aktifkan' : 'Tangguhkan' }}</button></form>
      @endunless</td>
    </tr>
  @endforeach
  </tbody></table></div></div>
{{ $users->links() }}
@endsection
