@forelse($messages as $m)
  <div class="bubble-row {{ $m->sender_id === $me ? 'me' : 'them' }}">
    <div class="bubble">{!! nl2br(e($m->body)) !!}<small>{{ $m->created_at->translatedFormat('d M, H:i') }}</small></div>
  </div>
@empty
  <p class="muted center" style="padding:2rem 0">Belum ada pesan. Tanyakan hal yang ingin kamu ketahui sebelum booking.</p>
@endforelse
