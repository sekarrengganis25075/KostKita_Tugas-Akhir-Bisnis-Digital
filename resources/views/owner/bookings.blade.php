@extends('layouts.dash')
@section('title', 'Booking Masuk')
@section('dash')
<div class="page-head"><div><span class="eyebrow">Respons maks. {{ config('kostkita.owner_response_hours') }} jam</span><h1>Booking masuk</h1></div></div>
<div class="tabs">
  <a class="tab {{ ! $status ? 'active' : '' }}" href="{{ route('owner.bookings.index') }}">Semua</a>
  @foreach($labels as $k => $l)<a class="tab {{ $status === $k ? 'active' : '' }}" href="{{ route('owner.bookings.index', ['status' => $k]) }}">{{ $l }}</a>@endforeach
</div>

@forelse($bookings as $b)
  <div class="card mb-2">
    <div class="flex between wrap gap-2">
      <div>
        <div class="flex gap-1 items-center wrap"><b style="font-family:var(--display);font-size:1.1rem">{{ $b->student->name }}</b><span class="chip chip-{{ $b->status_tone }}">{{ $b->status_label }}</span></div>
        <div class="muted small">{{ $b->code }} · {{ $b->listing->name }}</div>
        <div class="mt-1 small">Masuk <b>{{ $b->check_in->translatedFormat('d M Y') }}</b> · {{ $b->duration_months }} bulan · {{ $b->method_label }}</div>
        @if($b->notes)<div class="small muted mt-1">“{{ $b->notes }}”</div>@endif
      </div>
      <div style="text-align:right">
        <div class="price">@rupiah($b->total_amount)</div>
        <div class="small muted">DP @rupiah($b->dp_amount) + layanan @rupiah($b->service_fee)</div>
        <div class="small muted">Komisi KostKita {{ config('kostkita.commission_percent') }}%: @rupiah($b->commission_amount)</div>
      </div>
    </div>
    @if($b->status === 'paid')
      <div class="alert-box alert-butter mt-2 small"><x-icon name="calendar" :size="18"/> Dibayar {{ $b->paid_at?->diffForHumans() }}. Respons sebelum {{ $b->paid_at?->addHours(config('kostkita.owner_response_hours'))->translatedFormat('d M, H:i') }}.</div>
      <div class="grid grid-2 mt-2">
        <form method="POST" action="{{ route('owner.bookings.confirm', $b) }}" class="card card-flat">@csrf
          <div class="field"><label for="c{{ $b->id }}">Pesan untuk penyewa (opsional)</label><input class="input" id="c{{ $b->id }}" name="owner_note" maxlength="300" placeholder="mis. Kamar no. 5, hubungi saya saat tiba"></div>
          <button class="btn btn-mint btn-block" type="submit"><x-icon name="check" :size="17"/> Konfirmasi booking</button></form>
        <form method="POST" action="{{ route('owner.bookings.reject', $b) }}" class="card card-flat" data-confirm="Tolak booking ini? Dana dikembalikan 100% ke mahasiswa.">@csrf
          <div class="field"><label for="r{{ $b->id }}">Alasan penolakan</label><input class="input" id="r{{ $b->id }}" name="owner_note" maxlength="300" placeholder="Wajib diisi"></div>
          <button class="btn btn-rose btn-block" type="submit"><x-icon name="x" :size="17"/> Tolak & refund</button></form>
      </div>
    @elseif($b->status === 'confirmed')
      @if($b->checked_in_at)
        <div class="alert-box alert-mint mt-2 small"><x-icon name="check" :size="18"/> Check-in terverifikasi {{ $b->checked_in_at->translatedFormat('d M Y H:i') }}.</div>
      @else
        <form method="POST" action="{{ route('owner.bookings.checkin', $b) }}" class="flex gap-1 wrap mt-2 items-end">@csrf
          <div class="field" style="margin:0;flex:1;min-width:200px"><label for="k{{ $b->id }}">Verifikasi check-in ({{ $b->check_in->translatedFormat('d M Y') }})</label>
            <input class="input" id="k{{ $b->id }}" name="code" maxlength="30" placeholder="Kode e-voucher dari mahasiswa" autocomplete="off"></div>
          <button class="btn btn-mint" type="submit"><x-icon name="check" :size="17"/> Verifikasi</button>
        </form>
      @endif
      @if($b->owner_note)<div class="small muted mt-1">Catatanmu: {{ $b->owner_note }}</div>@endif
    @elseif($b->owner_note)
      <div class="small muted mt-2">Catatanmu: {{ $b->owner_note }}</div>
    @endif
  </div>
@empty
  <div class="card empty"><div class="big">📭</div><h2>Belum ada booking</h2><p class="muted">Booking yang sudah dibayar mahasiswa akan muncul di sini.</p></div>
@endforelse
{{ $bookings->links() }}
@endsection
