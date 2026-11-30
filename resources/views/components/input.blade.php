@props(['label', 'name', 'type' => 'text', 'value' => null])
<label class="field"><span>{{ $label }}</span>
  <input name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" {{ $attributes }}>
</label>
