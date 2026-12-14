@props(['name' => 'payment_method', 'selected' => 'qris'])
@php
    $groups = collect(config('kostkita.payment_methods'))->map(fn ($m, $id) => $m + ['id' => $id])->groupBy('grup');
@endphp
<div class="pay-picker">
  @foreach($groups as $grup => $items)
    <div class="pay-group">
      <div class="pay-group-title">{{ $grup }}</div>
      <div class="pay-grid">
        @foreach($items as $m)
          <label class="pay-opt">
            <input type="radio" name="{{ $name }}" value="{{ $m['id'] }}" @checked($selected === $m['id'])>
            <span><x-payment-logo :method="$m['id']"/><b>{{ $m['nama'] }}</b></span>
          </label>
        @endforeach
      </div>
    </div>
  @endforeach
</div>
