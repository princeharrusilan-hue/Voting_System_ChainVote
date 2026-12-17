@props(['name', 'size' => 20])
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->class('shrink-0') }}>
    @switch($name)
        @case('arrow') <path d="M4 12h15m-6-6 6 6-6 6"/> @break
        @case('calendar') <rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-14 5h3"/> @break
        @case('ballot') <path d="m10 3 8 2-2 8-8-2zM4 11l-2 5v5h20v-5l-2-5M2 16h20m-14-3h8"/> @break
        @case('receipt') <path d="M5 3h14v18l-3-2-4 2-4-2-3 2zM9 8h6m-6 4h5"/> @break
        @case('shield') <path d="m12 2 8 3v6c0 5-4 9-8 11-4-2-8-6-8-11V5z"/><path d="m8.5 12 2.4 2.4 4.8-5"/> @break
        @case('review') <rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6m-6 5 2 2 4-4"/> @break
        @case('check') <path d="m5 12 4.5 4.5L19 7"/> @break
        @case('chevron') <path d="m9 5 7 7-7 7"/> @break
        @case('down') <path d="m6 9 6 6 6-6"/> @break
        @case('close') <path d="m6 6 12 12M18 6 6 18"/> @break
        @case('copy') <rect x="8" y="8" width="12" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/> @break
        @case('download') <path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/> @break
        @case('edit') <path d="m4 16-1 5 5-1L20 8l-4-4zM13 7l4 4"/> @break
        @case('user') <circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/> @break
    @endswitch
</svg>
