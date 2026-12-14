@php
  $errorList = $errors->all();
@endphp
<div class="toasts" aria-live="polite">
  @if(session('success'))
    <div class="toast toast-success" role="status" data-autohide="5000">
      <x-icon name="check" :size="20"/>
      <div class="toast-body">{{ session('success') }}</div>
      <button type="button" class="toast-x" aria-label="Tutup pesan">&times;</button><span class="toast-bar"></span>
    </div>
  @endif
  @if(session('error'))
    <div class="toast toast-error" role="alert" data-autohide="5000">
      <x-icon name="alert" :size="20"/>
      <div class="toast-body">{{ session('error') }}</div>
      <button type="button" class="toast-x" aria-label="Tutup pesan">&times;</button><span class="toast-bar"></span>
    </div>
  @endif
  @if(count($errorList))
    <div class="toast toast-error" role="alert" data-autohide="5000">
      <x-icon name="alert" :size="20"/>
      <div class="toast-body">
        @if(count($errorList) === 1)
          {{ $errorList[0] }}
        @else
          <b>Ada {{ count($errorList) }} isian yang perlu diperbaiki</b>
          <ul>@foreach(array_slice($errorList, 0, 4) as $m)<li>{{ $m }}</li>@endforeach @if(count($errorList) > 4)<li>dan {{ count($errorList) - 4 }} lainnya…</li>@endif</ul>
        @endif
      </div>
      <button type="button" class="toast-x" aria-label="Tutup pesan">&times;</button><span class="toast-bar"></span>
    </div>
  @endif
</div>
