@props(['status', 'dark' => false])
@php
    $tone = match ($status) {
        'valid' => $dark ? 'bg-valid-dark' : 'bg-valid',
        'tampered' => $dark ? 'bg-tampered-dark' : 'bg-tampered',
        default => $dark ? 'bg-pending-dark' : 'bg-pending',
    };
@endphp
<span {{ $attributes->merge(['class' => $dark ? 'badge bg-white/10 text-white' : 'badge']) }}>
    <span class="dot {{ $tone }}" aria-hidden="true"></span>{{ $status }}
</span>
