@props(['dark' => false])
<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }} aria-label="{{ config('app.name') }} home">
    {{-- Two linked blocks: the chain --}}
    <svg width="28" height="28" viewBox="0 0 28 28" aria-hidden="true">
        <rect x="1" y="1" width="15" height="15" rx="4" fill="#0052ff"/>
        <rect x="12" y="12" width="15" height="15" rx="4" fill="none" stroke="{{ $dark ? '#ffffff' : '#0d253d' }}" stroke-width="2"/>
    </svg>
    <span class="text-[19px] font-semibold tracking-[-0.3px] {{ $dark ? 'text-white' : 'text-ink' }}">{{ config('app.name') }}</span>
</a>
