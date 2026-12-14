@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'prefix' => null])
<div class="field">
  <label for="{{ $name }}">{{ $label }}</label>
  @if($prefix)<div class="input-prefix"><span>{{ $prefix }}</span>@endif
  <input class="input @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
         value="{{ $type === 'password' ? '' : old($name, $value) }}" {{ $attributes }}>
  @if($prefix)</div>@endif
  @error($name)<div class="error-text">{{ $message }}</div>@enderror
  @if($hint)<div class="hint">{{ $hint }}</div>@endif
</div>
