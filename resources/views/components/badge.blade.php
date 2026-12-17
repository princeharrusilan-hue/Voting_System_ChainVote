@props(['tone' => 'neutral'])
@php
    $map = [
        'neutral' => ['badge', null],
        'primary' => ['badge bg-primary-tint text-primary', 'bg-primary'],
        'dark' => ['badge bg-ink text-white', null],
        'valid' => ['badge', 'bg-valid'],
        'tampered' => ['badge', 'bg-tampered'],
        'pending' => ['badge', 'bg-pending'],
    ];
    [$class, $dot] = $map[$tone] ?? $map['neutral'];
@endphp
<span {{ $attributes->merge(['class' => $class]) }}>
    @if ($dot)<span class="dot {{ $dot }}" aria-hidden="true"></span>@endif
    {{ $slot }}
</span>
