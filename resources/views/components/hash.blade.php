{{-- Truncated hash in mono; full value on hover and click-to-copy. --}}
@props(['value', 'full' => false, 'dark' => false])
@php
    $value = (string) $value;
    $short = $full || strlen($value) <= 16 ? $value : substr($value, 0, 8).'…'.substr($value, -6);
@endphp
<button type="button" x-data="copyable(@js($value))" @click="copy()" title="{{ $value }} (click to copy)"
    {{ $attributes->merge(['class' => ($dark ? 'hash-dark' : 'hash').' cursor-copy break-all text-left']) }}>
    <span x-show="!copied">{{ $short }}</span>
    <span x-show="copied" x-cloak class="font-sans font-semibold">Copied</span>
</button>
