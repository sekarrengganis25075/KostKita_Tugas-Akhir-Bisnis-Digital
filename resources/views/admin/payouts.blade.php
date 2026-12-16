@extends('layouts.dash')
@section('title', 'Pencairan Dana')
@section('dash')
<div class="page-head"><div><span class="eyebrow">Transfer DP ke pemilik</span><h1>Pencairan dana</h1></div>
  @if($dueTotal)<span class="chip chip-butter chip-lg">Siap cair: @rupiah($dueTotal)</span>@endif</div>

<div class="tabs">
  @foreach(['due' => 'Siap dicairkan', 'upcoming' => 'Terjadwal', 'paid' => 'Sudah dicairkan', 'cancelled' => 'Dibatalkan'] as $k => $l)
    <a class="tab {{ $tab === $k ? 'active' : '' }}" href="{{ route('admin.payouts.index', ['tab' => $k]) }}">{{ $l }} ({{ $counts[$k] }})</a>
  @endforeach
</div>

@forelse($payouts as $p)
  <div class="card mb-2">
    <div class="flex between wrap gap-2">
      <div>
        <div class="flex gap-1 items-center wrap"><b style="font-family:var(--display);font-size:1.1rem">{{ $p->owner->name }}</b><span class="chip chip-{{ $p->state_tone }}">{{ $p->state_label }}</span></div>
        <div class="muted small">{{ $p->booking->code }} · {{ $p->booking->listing->name }}</div>
        <div class="muted small">Check-in {{ $p->booking->check_in->translatedFormat('d M Y') }} · cair {{ $p->due_date->translatedFormat('d M Y') }}@if($p->owner->hasBankAccount()) · <b>{{ $p->owner->bank_name }} {{ $p->owner->bank_account_number }} a.n. {{ $p->owner->bank_account_name }}</b>@else · <span style="color:var(--rose-d,#c0392b)">rekening belum diisi</span>@endif @if($p->owner->phone) · WA {{ $p->owner->phone }}@endif</div>
      </div>
      <div style="text-align:right">
        <div style="font-family:var(--display);font-size:1.4rem;font-weight:800">@rupiah($p->amount)</div>
        <div class="muted small">DP @rupiah($p->booking->dp_amount) − komisi @rupiah($p->commission)</div>
      </div>
    </div>
    @if($p->isDue())
      <form class="flex gap-1 wrap mt-2" method="POST" action="{{ route('admin.payouts.pay', $p) }}" data-confirm="Tandai pencairan @rupiah($p->amount) ke {{ $p->owner->name }} sudah ditransfer?" data-confirm-title="Konfirmasi pencairan" data-confirm-ok="Ya, sudah ditransfer">
        @csrf
        <input class="input" style="flex:1;min-width:200px" name="reference" maxlength="60" placeholder="No. referensi transfer (opsional)" aria-label="No. referensi transfer">
        <button class="btn btn-mint btn-sm" type="submit"><x-icon name="check" :size="15"/> Tandai sudah ditransfer</button>
      </form>
    @elseif($p->status === 'paid')
      <div class="small mt-1"><b>Dicairkan:</b> {{ $p->paid_at->translatedFormat('d M Y, H:i') }}@if($p->reference) · ref {{ $p->reference }}@endif</div>
    @endif
  </div>
@empty
  <div class="card empty"><div class="big">💸</div><h2>Tidak ada pencairan</h2><p class="muted">Belum ada data di kategori ini.</p></div>
@endforelse
{{ $payouts->links() }}
@endsection
