@props(['icon', 'label', 'tone' => ''])
<div class="stat {{ $tone }}">
  <span class="stat-icon"><svg class="ic"><use href="#i-{{ $icon }}"/></svg></span>
  <div><small>{{ $label }}</small><b>{{ $slot }}</b></div>
</div>
