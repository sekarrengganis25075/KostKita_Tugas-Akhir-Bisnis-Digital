@extends('layouts.dash')
@section('title', 'Pencairan Dana')
@section('dash')
<div class="page-head"><div><span class="eyebrow">Cair H+{{ config('kostkita.payout_delay_days') }} setelah check-in</span><h1>Pencairan dana</h1></div></div>

<div class="alert-box alert-sky mb-3" role="note">
  <x-icon name="wallet" :size="20"/>
  <div>DP dari booking yang sudah kamu konfirmasi dicairkan <b>{{ config('kostkita.payout_delay_days') }} hari setelah tanggal check-in</b>, dikurangi komisi KostKita {{ config('kostkita.commission_percent') }}% dari sewa bulan pertama. Sisa sewa dibayar langsung oleh penghuni saat check-in. Admin memproses transfer dan akan mengabari lewat notifikasi.</div>
</div>

@unless(auth()->user()->hasBankAccount())
<div class="alert-box alert-rose mb-3" role="alert"><x-icon name="wallet" :size="20"/><div><b>Rekening belum diisi.</b> Admin tidak bisa mencairkan dana sebelum kamu mengisi rekening. <a href="{{ route('profile.edit') }}"><b>Isi sekarang</b></a></div></div>
@endunless

<div class="grid grid-3 mb-3">
  <div class="stat s-sky"><x-icon name="calendar" :size="28"/><small>Terjadwal</small><b>@rupiah($totals['upcoming'])</b><small>menunggu tanggal cair</small></div>
  <div class="stat s-butter"><x-icon name="wallet" :size="28"/><small>Siap dicairkan</small><b>@rupiah($totals['due'])</b><small>sedang diproses admin</small></div>
  <div class="stat s-mint"><x-icon name="check" :size="28"/><small>Sudah dicairkan</small><b>@rupiah($totals['paid'])</b><small>total diterima</small></div>
</div>

<div class="card">
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Booking</th><th>Check-in</th><th>Tanggal cair</th><th>Diterima</th><th>Status</th></tr></thead>
    <tbody>
    @forelse($payouts as $p)
      <tr>
        <td><b>{{ $p->booking->code }}</b><div class="muted small">{{ $p->booking->listing->name }} · {{ $p->booking->student->name }}</div></td>
        <td>{{ $p->booking->check_in->translatedFormat('d M Y') }}</td>
        <td>{{ $p->due_date->translatedFormat('d M Y') }}</td>
        <td><b>@rupiah($p->amount)</b><div class="muted small">komisi @rupiah($p->commission)</div></td>
        <td><span class="chip chip-{{ $p->state_tone }}">{{ $p->state_label }}</span>@if($p->paid_at)<div class="muted small">{{ $p->paid_at->translatedFormat('d M Y') }}@if($p->reference) · {{ $p->reference }}@endif</div>@endif</td>
      </tr>
    @empty
      <tr><td colspan="5" class="center muted" style="padding:2rem">Belum ada pencairan. Pencairan dibuat otomatis setelah kamu mengonfirmasi booking.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
<div class="mt-2">{{ $payouts->links() }}</div>
@endsection
