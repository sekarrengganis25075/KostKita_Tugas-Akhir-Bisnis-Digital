@extends('layouts.app')
@section('title', 'Booking ' . $listing->name)
@section('content')
<div class="container section" style="padding-top:2rem;max-width:1000px">
  <div class="crumbs" style="padding-top:0"><a href="{{ route('listings.show', $listing) }}">← Kembali ke {{ $listing->name }}</a></div>
  <h1>Booking kost</h1>
  <div class="grid" style="grid-template-columns:1.3fr 1fr;align-items:start">
    <form method="POST" action="{{ route('bookings.store', $listing) }}" class="card" novalidate>
      @csrf
      <div class="row row-2">
        <x-field name="check_in" label="Tanggal masuk" type="date" :value="now()->addDays(7)->toDateString()" min="{{ now()->toDateString() }}" max="{{ now()->addMonths(6)->toDateString() }}" required/>
        <div class="field"><label for="duration_months">Lama sewa</label>
          <select class="select" id="duration_months" name="duration_months">
            @foreach([1,3,6,9,12] as $m)<option value="{{ $m }}" @selected((int) old('duration_months', 6) === $m)>{{ $m }} bulan</option>@endforeach
          </select>
          @error('duration_months')<div class="error-text">{{ $message }}</div>@enderror
          <div class="hint">Estimasi sewa total: <b id="rent-estimate" data-price="{{ $listing->price }}">@rupiah($listing->price)</b> (dibayar ke pemilik)</div>
        </div>
      </div>

      <div class="field">
        <span class="label">Metode pembayaran DP</span>
        <x-payment-picker name="payment_method" :selected="old('payment_method', 'qris')"/>
        @error('payment_method')<div class="error-text">{{ $message }}</div>@enderror
      </div>

      <div class="field"><label for="notes">Catatan untuk pemilik (opsional)</label>
        <textarea class="textarea @error('notes') is-invalid @enderror" id="notes" name="notes" maxlength="500" placeholder="Mis. perkiraan jam tiba, kebutuhan khusus…">{{ old('notes') }}</textarea>
        @error('notes')<div class="error-text">{{ $message }}</div>@enderror</div>

      <div class="field">
        <label class="check"><input type="checkbox" name="agree" value="1" @checked(old('agree'))>
          <span>Saya memahami kebijakan: pemilik menolak / tidak merespons {{ config('kostkita.owner_response_hours') }} jam → refund 100%; batal ≥ {{ config('kostkita.cancel_free_days') }} hari sebelum masuk → refund dikurangi biaya admin @rupiah(config('kostkita.cancel_admin_fee')); batal lebih dekat → mengikuti kebijakan pemilik (tanpa refund).</span></label>
        @error('agree')<div class="error-text">{{ $message }}</div>@enderror
      </div>
      <button class="btn btn-primary btn-lg btn-block" type="submit">Buat booking & lanjut bayar</button>
    </form>

    <div class="card">
      <img src="{{ $listing->photos->first()?->url }}" alt="" style="border-radius:16px;aspect-ratio:16/10;object-fit:cover;width:100%;margin-bottom:1rem">
      <h3 style="margin-bottom:.2rem">{{ $listing->name }}</h3>
      <div class="muted small mb-2">{{ $listing->address }}, {{ $listing->city }}</div>
      <b class="small">Rincian biaya (transparan)</b>
      <table class="cost-table mt-1">
        <tr><td>Harga sewa / bulan{{ $listing->is_sharing ? ' (per orang)' : '' }}</td><td>@rupiah($listing->price)</td></tr>
        <tr><td>DP {{ config('kostkita.dp_percent') }}% (dibayar sekarang)</td><td>@rupiah($quote['dp'])</td></tr>
        <tr><td>Biaya layanan KostKita</td><td>@rupiah($quote['fee'])</td></tr>
        <tr class="total"><td>Total hari ini</td><td>@rupiah($quote['total'])</td></tr>
      </table>
      <p class="small muted mt-2 mb-0">Sisa pembayaran sewa diselesaikan dengan pemilik saat check-in. Batas pembayaran DP {{ config('kostkita.payment_expiry_minutes') }} menit setelah booking dibuat (lewat itu booking otomatis kedaluwarsa).</p>
    </div>
  </div>
</div>
@endsection
