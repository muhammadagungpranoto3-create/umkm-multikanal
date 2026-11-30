@props(['label', 'name'])
<label class="field"><span>{{ $label }}</span>
  <select name="{{ $name }}" {{ $attributes }}>{{ $slot }}</select>
</label>
