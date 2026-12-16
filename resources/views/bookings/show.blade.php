@extends('layouts.app')
@section('title', 'Booking ' . $booking->code)
@section('content')
@php
  $l = $booking->listing;
  $steps = ['pending_payment' => 'Bayar DP', 'paid' => 'Konfirmasi pemilik', 'confirmed' => 'E-voucher'];
  $order = array_keys($steps);
  $idx = array_search($booking->status, $order);
@endphp
<div class="container section" style="padding-top:2rem;max-width:1000px" id="live-booking" data-code="{{ $booking->code }}" data-status="{{ $booking->status }}">
  <div class="crumbs" style="padding-top:0"><a href="{{ route('bookings.index') }}">← Semua booking</a></div>
  <div class="page-head">
    <div><span class="eyebrow">Booking {{ $booking->code }}</span><h1>{{ $l->name }}</h1></div>
    <span class="chip chip-{{ $booking->status_tone }} chip-lg">{{ $booking->status_label }}</span>
  </div>

  @if($booking->isActive())
    <div class="alert-box alert-butter mb-3" role="note">
      <x-icon name="shield" :size="20"/>
      <div>Bayar DP hanya lewat KostKita. Jangan transfer DP ke pemilik lewat WhatsApp atau rekening pribadi, karena di luar platform tidak ada perlindungan refund. Tombol chat WhatsApp pemilik muncul setelah pemilik mengonfirmasi booking; gunakan untuk koordinasi (jam datang, kunci, dll).</div>
    </div>
  @endif

  <div class="timeline mb-3">
    @foreach($steps as $k => $label)
      <span class="st {{ $idx !== false && array_search($k, $order) < $idx ? 'done' : '' }} {{ $booking->status === $k ? 'now' : '' }} {{ $booking->status === 'confirmed' && $k === 'confirmed' ? 'done' : '' }}">{{ $label }}</span>@if(! $loop->last)<span class="muted">→</span>@endif
    @endforeach
    @if(! in_array($booking->status, $order))<span class="muted">→</span><span class="st now" style="background:var(--rose);color:var(--rose-t)">{{ $booking->status_label }}</span>@endif
  </div>

  <div class="grid" style="grid-template-columns:1.2fr 1fr;align-items:start">
    <div style="display:grid;gap:1.2rem">

      @if($booking->status === 'pending_payment')
        @php
          $grup = $booking->method_group;
          $qrText = 'KOSTKITA-SIMULASI|' . $booking->code . '|' . $booking->total_amount;
          $cells = [];
          for ($i = 0; $i < 441; $i++) {   // QR tiruan sebagai cadangan jika pustaka QR gagal dimuat
              $r = intdiv($i, 21); $c = $i % 21;
              if (($r < 7 && $c < 7) || ($r < 7 && $c > 13) || ($r > 13 && $c < 7)) {
                  $lr = $r < 7 ? $r : $r - 14; $lc = $c < 7 ? $c : $c - 14;
                  $cells[] = $lr == 0 || $lr == 6 || $lc == 0 || $lc == 6 || ($lr >= 2 && $lr <= 4 && $lc >= 2 && $lc <= 4);
              } else { $cells[] = crc32($booking->code . $i) % 2 === 0; }
          }
          $steps = match ($grup) {
              'Transfer Bank' => ['Buka aplikasi m-banking atau ATM ' . strtoupper($booking->payment_method) . '.', 'Pilih menu Virtual Account lalu masukkan nomor di atas.', 'Periksa nominal dan nama KostKita, lalu konfirmasi.', 'Setelah "berhasil", tekan tombol Konfirmasi Pembayaran di bawah (simulasi).'],
              'QRIS'          => ['Buka aplikasi m-banking atau e-wallet apa pun yang mendukung QRIS.', 'Pindai kode QR di atas.', 'Periksa nominal lalu selesaikan pembayaran.', 'Setelah "berhasil", tekan tombol Konfirmasi Pembayaran di bawah (simulasi).'],
              default         => ['Buka aplikasi ' . $booking->method_label . '.', 'Pilih Bayar lalu masukkan kode referensi di atas.', 'Periksa nominal lalu konfirmasi dengan PIN.', 'Setelah "berhasil", tekan tombol Konfirmasi Pembayaran di bawah (simulasi).'],
          };
        @endphp
        <div class="card pay-card">
          <div class="pay-banner">
            <div class="flex between items-center gap-1 wrap"><span class="pay-brand">KostKita · Pembayaran Simulasi</span><span class="chip chip-butter">Menunggu Pembayaran</span></div>
            <div class="pay-amount">@rupiah($booking->total_amount)</div>
            <div class="pay-code">{{ $booking->code }}</div>
          </div>
          <div class="pay-body">
            <div class="pay-method"><x-payment-logo :method="$booking->payment_method"/><b>Instruksi Pembayaran ({{ $booking->method_label }})</b></div>
            <div class="pay-timer">Batas waktu pembayaran: <span id="pay-timer" data-deadline="{{ $booking->expires_at->timestamp * 1000 }}">--:--:--</span></div>

            @if($grup === 'QRIS')
              <div class="pay-box center">
                <div id="pay-qr" data-qr="{{ $qrText }}" class="pay-qr"><div class="qr" aria-label="Kode QR (simulasi)">@foreach($cells as $on)<i class="{{ $on ? '' : 'o' }}"></i>@endforeach</div></div>
                <div class="pay-ref-sm">{{ $booking->payment_ref }}</div>
              </div>
            @else
              <div class="pay-box center">
                <div class="small muted">{{ $grup === 'Transfer Bank' ? 'Nomor Virtual Account Simulasi' : 'Kode Referensi E-Wallet Simulasi' }}</div>
                <div class="pay-ref-row"><span class="pay-ref" id="pay-ref">{{ $booking->payment_ref }}</span>
                  <button type="button" class="pay-copy" data-copy="{{ $booking->payment_ref }}">Salin</button></div>
              </div>
            @endif

            <details class="pay-howto"><summary>Cara membayar</summary>
              <ol>@foreach($steps as $st)<li>{{ $st }}</li>@endforeach</ol>
            </details>

            <div class="pay-actions">
              <form method="POST" action="{{ route('bookings.pay', $booking) }}" data-confirm="Yakin ingin mengonfirmasi pembayaran DP ini?" data-confirm-title="Konfirmasi Pembayaran" data-confirm-ok="Ya, Konfirmasi">@csrf
                <button class="btn btn-primary btn-lg btn-block" type="submit"><x-icon name="wallet" :size="20"/> Konfirmasi Pembayaran</button></form>
              <form method="POST" action="{{ route('bookings.cancel', $booking) }}" data-confirm="Yakin ingin membatalkan transaksi ini? Belum ada dana yang dibayar." data-confirm-title="Batalkan Transaksi" data-confirm-ok="Ya, Batalkan" data-confirm-tone="danger">@csrf
                <button class="btn btn-rose btn-lg" type="submit">Batalkan</button></form>
            </div>
            <p class="small muted center mt-2 mb-0">Mode sandbox: tidak ada uang sungguhan. Tombol konfirmasi meniru notifikasi "pembayaran berhasil" dari payment gateway.</p>
          </div>
        </div>
      @endif

      @if($booking->status === 'paid')
        <div class="card"><div class="alert-box alert-sky"><x-icon name="calendar" :size="20"/><div><b>Menunggu konfirmasi pemilik.</b> Pemilik punya {{ config('kostkita.owner_response_hours') }} jam sejak pembayaran ({{ $booking->paid_at?->translatedFormat('d M, H:i') }}). Jika menolak atau tidak merespons, dana kembali 100% otomatis.</div></div></div>
      @endif

      @if($booking->status === 'confirmed')
        <div class="voucher">
          <span class="chip chip-mint">E-voucher</span>
          <div class="code">{{ $booking->code }}</div>
          @if($booking->checked_in_at)
            <div class="chip chip-mint mt-1"><x-icon name="check" :size="14"/> Sudah check-in {{ $booking->checked_in_at->translatedFormat('d M Y H:i') }}</div>
          @else
            <div class="muted">Tunjukkan kode ini ke pemilik saat check-in pada <b>{{ $booking->check_in->translatedFormat('l, d F Y') }}</b>. Pemilik akan memverifikasinya.</div>
            <button type="button" class="pay-copy mt-1" data-copy="{{ $booking->code }}">Salin kode</button>
          @endif
          @if($booking->owner_note)<p class="small mt-1 mb-0">Pesan pemilik: “{{ $booking->owner_note }}”</p>@endif
        </div>
      @endif

      @if(in_array($booking->status, ['rejected', 'cancelled']) && $booking->refund_amount !== null)
        <div class="card"><div class="alert-box alert-mint"><x-icon name="wallet" :size="20"/><div><b>Refund @rupiah($booking->refund_amount)</b> {{ $booking->refunded_at ? 'diproses ' . $booking->refunded_at->translatedFormat('d M Y, H:i') : '' }} ke metode pembayaran asal.
          @if($booking->status === 'rejected' && $booking->owner_note)<br>Alasan pemilik: {{ $booking->owner_note }}@endif</div></div></div>
      @elseif($booking->status === 'cancelled')
        <div class="card"><p class="muted" style="margin:0">Booking dibatalkan{{ $booking->refund_amount === 0 ? ' — sesuai kebijakan, tidak ada refund.' : '.' }}</p></div>
      @elseif($booking->status === 'expired')
        <div class="card"><p class="muted" style="margin:0">Batas waktu pembayaran terlewati. Kamu bisa membuat booking baru kapan saja.</p><a class="btn btn-primary mt-1" href="{{ route('listings.show', $l) }}">Lihat kost lagi</a></div>
      @endif

      @if($booking->status === 'confirmed')
        <div class="card">
          <h3>Setelah check-in</h3>
          <p class="muted">Sudah menghuni? Bagikan pengalamanmu untuk membantu mahasiswa lain.</p>
          <a class="btn btn-peach" href="{{ route('listings.show', $l) }}#ulasan">Tulis ulasan</a>
        </div>
      @endif

      @if(in_array($booking->status, ['paid', 'confirmed']))
        <details class="card card-flat" {{ $errors->hasAny(['reason', 'detail']) ? 'open' : '' }}>
          <summary style="cursor:pointer;font-weight:700"><x-icon name="flag" :size="17"/> Kamar tidak sesuai deskripsi? Ajukan komplain</summary>
          @if($hasReport)
            <p class="muted mt-2 mb-0">Komplain sudah dikirim. Admin merespons maksimal 1×24 jam; penyelesaian ≤ 5 hari kerja (refund penuh atau relokasi).</p>
          @else
            <form method="POST" action="{{ route('bookings.complain', $booking) }}" class="mt-2" novalidate>@csrf
              <div class="field"><label for="reason">Alasan</label><select class="select" id="reason" name="reason">@foreach($reasons as $k => $label)<option value="{{ $k }}" @selected(old('reason', 'kamar_tidak_sesuai') === $k)>{{ $label }}</option>@endforeach</select>@error('reason')<div class="error-text">{{ $message }}</div>@enderror</div>
              <div class="field"><label for="detail">Ceritakan kondisinya</label><textarea class="textarea @error('detail') is-invalid @enderror" id="detail" name="detail">{{ old('detail') }}</textarea>@error('detail')<div class="error-text">{{ $message }}</div>@enderror</div>
              <button class="btn btn-rose btn-sm" type="submit">Kirim komplain</button>
            </form>
          @endif
        </details>
      @endif
    </div>

    <div style="display:grid;gap:1.2rem">
      <div class="card">
        <img src="{{ $l->photos->first()?->url }}" alt="" style="border-radius:16px;aspect-ratio:16/10;object-fit:cover;width:100%;margin-bottom:1rem">
        <b>{{ $l->name }}</b><div class="muted small mb-2">{{ $l->address }}, {{ $l->city }}</div>
        <table class="cost-table">
          <tr><td>Tanggal masuk</td><td>{{ $booking->check_in->translatedFormat('d M Y') }}</td></tr>
          <tr><td>Lama sewa</td><td>{{ $booking->duration_months }} bulan</td></tr>
          <tr><td>Harga sewa / bulan</td><td>@rupiah($booking->monthly_price)</td></tr>
          <tr><td>DP</td><td>@rupiah($booking->dp_amount)</td></tr>
          <tr><td>Biaya layanan</td><td>@rupiah($booking->service_fee)</td></tr>
          <tr class="total"><td>Total dibayar</td><td>@rupiah($booking->total_amount)</td></tr>
          <tr><td>Metode</td><td><span class="flex items-center gap-1" style="justify-content:flex-end"><x-payment-logo :method="$booking->payment_method"/>{{ $booking->method_label }}</span></td></tr>
        </table>
        @if($booking->notes)<p class="small muted mt-2 mb-0">Catatanmu: {{ $booking->notes }}</p>@endif
        <div class="flex gap-1 mt-2 wrap">
          <a class="btn btn-ghost btn-sm" href="{{ route('listings.show', $l) }}">Lihat kost</a>
          @if($booking->status === 'confirmed')
            <a class="btn btn-wa btn-sm" href="{{ route('listings.contact', $l) }}?booking={{ $booking->code }}" target="_blank" rel="noopener"><x-icon name="chat" :size="16"/> Chat pemilik</a>
          @endif
        </div>
      </div>

      @if($booking->isActive() && $booking->status !== 'pending_payment')
        <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="card card-flat danger-zone"
              data-confirm="Batalkan booking ini? @if(in_array($booking->status, ['paid','confirmed']))Refund mengikuti kebijakan pembatalan.@endif">
          @csrf
          <b>Batalkan booking</b>
          <p class="small muted">@if($booking->status === 'pending_payment')Belum ada dana yang dibayar, pembatalan gratis.@else Batal ≥ {{ config('kostkita.cancel_free_days') }} hari sebelum masuk: refund dikurangi @rupiah(config('kostkita.cancel_admin_fee')). Lebih dekat dari itu: tanpa refund.@endif</p>
          <button class="btn btn-rose btn-sm" type="submit">Batalkan booking</button>
        </form>
      @endif
    </div>
  </div>
</div>
@endsection

@push('scripts')
@if($booking->status === 'pending_payment' && $booking->method_group === 'QRIS')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
  window.addEventListener('load', function () {
    var el = document.getElementById('pay-qr'); if (!el || typeof QRCode === 'undefined') return;
    el.innerHTML = ''; new QRCode(el, { text: el.getAttribute('data-qr'), width: 190, height: 190, correctLevel: QRCode.CorrectLevel.M });
  });
</script>
@endif
@endpush
