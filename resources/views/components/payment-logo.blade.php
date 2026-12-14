@props(['method' => null])
@php
    $slug = $method === 'shopeepay' ? 'shopee-pay' : $method;
    $label = config("kostkita.payment_methods.$method.nama", strtoupper((string) $method ?: 'Simulasi'));
    $ada = $slug && file_exists(public_path("images/payment-logos/{$slug}.svg"));
@endphp
@if($ada)
  <img class="pay-logo" src="{{ asset("images/payment-logos/{$slug}.svg") }}" alt="{{ $label }}" loading="lazy" width="48" height="28">
@else
  <span class="pay-logo pay-logo-text">{{ strtoupper((string) $method ?: 'SIM') }}</span>
@endif
